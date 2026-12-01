<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\User;
use App\Services\AccessService;
use App\Services\GuestQrCode;
use App\Services\GuestSpreadsheetService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvitationGuestController extends Controller
{
    public function __construct(
        private readonly GuestSpreadsheetService $spreadsheets,
        private readonly GuestQrCode $qrCode,
    ) {}

    public function index(Request $request, Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'rsvp' => ['nullable', Rule::in(['pending', 'attending', 'not_attending', 'maybe'])],
            'delivery' => ['nullable', Rule::in(['pending', 'sent', 'failed'])],
        ]);
        $query = $invitation->guests()->with('invitation');

        if ($search = $filters['search'] ?? null) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('whatsapp', 'like', '%'.$search.'%')
                    ->orWhere('group_name', 'like', '%'.$search.'%');
            });
        }

        $query
            ->when($filters['category'] ?? null, fn ($builder, $category) => $builder->where('category', $category))
            ->when($filters['rsvp'] ?? null, fn ($builder, $status) => $builder->where('rsvp_status', $status))
            ->when($filters['delivery'] ?? null, fn ($builder, $status) => $builder->where('delivery_status', $status));

        $guests = $query->orderBy('name')->paginate(25)->withQueryString();

        return view('mockup.user.guests', [
            'invitation' => $invitation,
            'guests' => $guests,
            'filters' => $filters,
            'categories' => $invitation->guests()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'stats' => [
                'total' => $invitation->guests()->count(),
                'sent' => $invitation->guests()->where('delivery_status', 'sent')->count(),
                'pending' => $invitation->guests()->where('delivery_status', 'pending')->count(),
                'visits' => $invitation->guests()->sum('visit_count'),
            ],
        ]);
    }

    public function create(Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);

        return view('mockup.user.guest-form', ['invitation' => $invitation, 'guest' => null]);
    }

    public function store(Request $request, Invitation $invitation, AccessService $access): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate($this->guestRules());
        DB::transaction(function () use ($invitation, $attributes, $access): void {
            User::query()->whereKey($invitation->user_id)->lockForUpdate()->firstOrFail();
            $this->rejectDuplicate($invitation, $attributes);
            $access->assertGuestQuota($invitation, 1);
            $invitation->guests()->create($attributes);
        });

        return redirect()->route('invitation.guests.index', $invitation)->with('success', 'Tamu berhasil ditambahkan.');
    }

    public function edit(Invitation $invitation, InvitationGuest $guest): View
    {
        $this->authorizeGuest($invitation, $guest);

        return view('mockup.user.guest-form', compact('invitation', 'guest'));
    }

    public function update(Request $request, Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        $this->authorizeGuest($invitation, $guest);
        $attributes = $request->validate($this->guestRules());
        $this->rejectDuplicate($invitation, $attributes, $guest);
        $guest->update($attributes);

        return redirect()->route('invitation.guests.index', $invitation)->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        $this->authorizeGuest($invitation, $guest);
        $guest->delete();

        return back()->with('success', 'Tamu berhasil dihapus.');
    }

    public function bulkDelete(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer']]);
        $deleted = $invitation->guests()->whereIn('id', $attributes['ids'])->delete();

        return back()->with('success', "{$deleted} tamu berhasil dihapus.");
    }

    public function bulkUpdate(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'delivery_status' => ['required', Rule::in(['pending', 'sent', 'failed'])],
        ]);
        $status = $attributes['delivery_status'];
        $updated = $invitation->guests()->whereIn('id', $attributes['ids'])->update([
            'delivery_status' => $status,
            'delivered_at' => $status === 'sent' ? now() : null,
            'updated_at' => now(),
        ]);

        return back()->with('success', "{$updated} status pengiriman berhasil diperbarui.");
    }

    public function regenerateToken(Invitation $invitation, InvitationGuest $guest): RedirectResponse
    {
        $this->authorizeGuest($invitation, $guest);
        do {
            $token = Str::random(64);
        } while (InvitationGuest::query()->where('token', $token)->exists());

        $guest->forceFill(['token' => $token])->save();

        return back()->with('success', 'Tautan personal baru berhasil dibuat.');
    }

    public function downloadTemplate(Invitation $invitation): StreamedResponse
    {
        Gate::authorize('update', $invitation);

        return $this->spreadsheets->downloadTemplate();
    }

    public function export(Invitation $invitation, Request $request): StreamedResponse
    {
        Gate::authorize('view', $invitation);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'rsvp' => ['nullable', Rule::in(['pending', 'attending', 'not_attending', 'maybe'])],
            'delivery' => ['nullable', Rule::in(['pending', 'sent', 'failed'])],
        ]);

        return $this->spreadsheets->downloadGuests($this->filteredGuests($invitation, $filters));
    }

    public function importPreview(Request $request, Invitation $invitation): View
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ]);
        $result = $this->spreadsheets->previewImport($invitation, $attributes['file']);
        $batch = (string) Str::uuid();
        $request->session()->put($this->importSessionKey($batch), [
            'user_id' => $request->user()->id,
            'invitation_id' => $invitation->id,
            'valid' => $result['valid'],
            'failed' => $result['failed'],
        ]);

        return view('mockup.user.guest-import-preview', [
            'invitation' => $invitation,
            'batch' => $batch,
            'valid' => $result['valid'],
            'failed' => $result['failed'],
        ]);
    }

    public function import(Request $request, Invitation $invitation, string $batch, AccessService $access): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_unless(Str::isUuid($batch), 404);
        $key = $this->importSessionKey($batch);
        $preview = $request->session()->get($key);
        abort_unless(
            is_array($preview)
                && $preview['user_id'] === $request->user()->id
                && $preview['invitation_id'] === $invitation->id,
            404
        );

        [$created, $failed] = DB::transaction(function () use ($invitation, $preview, $access): array {
            User::query()->whereKey($invitation->user_id)->lockForUpdate()->firstOrFail();
            [$rows, $duplicates] = $this->spreadsheets->removeExistingDuplicates($invitation, $preview['valid']);
            $access->assertGuestQuota($invitation, count($rows));
            foreach ($rows as $row) {
                $invitation->guests()->create($row);
            }

            return [
                count($rows),
                count($preview['failed']) + count($duplicates),
            ];
        });
        $request->session()->forget($key);

        return redirect()->route('invitation.guests.index', $invitation)
            ->with('success', "{$created} tamu berhasil diimpor; {$failed} baris gagal atau duplikat.");
    }

    public function qr(Invitation $invitation, InvitationGuest $guest): View
    {
        $this->authorizeGuest($invitation, $guest);

        return view('mockup.user.guest-qr', [
            'invitation' => $invitation,
            'guest' => $guest,
            'qrSvg' => $this->qrCode->svg($guest->personalUrl()),
        ]);
    }

    public function downloadQr(Invitation $invitation, InvitationGuest $guest): Response
    {
        $this->authorizeGuest($invitation, $guest);
        $filename = Str::slug($guest->name).'-qr.svg';

        return response($this->qrCode->svg($guest->personalUrl()), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function checkIn(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $attributes = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'allow_repeat' => ['sometimes', 'boolean'],
        ]);
        $guest = $invitation->guests()->where('token', $attributes['token'])->firstOrFail();
        $adminOverride = $request->boolean('allow_repeat')
            && $request->user()->hasAnyRole(['admin', 'super-admin']);

        if ($guest->checked_in_at && ! $adminOverride) {
            throw ValidationException::withMessages(['token' => 'Tamu ini sudah melakukan check-in.']);
        }

        $guest->forceFill(['checked_in_at' => now()])->save();

        return back()->with('success', 'Check-in berhasil dicatat untuk '.$guest->name.'.');
    }

    private function guestRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^(?=.*\\d)[0-9+\\s().-]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'group_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function rejectDuplicate(Invitation $invitation, array $attributes, ?InvitationGuest $except = null): void
    {
        $duplicateKey = $this->spreadsheets->normalizedDuplicateKey($attributes['name'], $attributes['whatsapp']);
        $duplicate = $invitation->guests()
            ->when($except, fn ($query) => $query->where('id', '!=', $except->id))
            ->get(['id', 'name', 'whatsapp'])
            ->contains(fn (InvitationGuest $guest) => $this->spreadsheets->normalizedDuplicateKey($guest->name, $guest->whatsapp) === $duplicateKey);

        if ($duplicate) {
            throw ValidationException::withMessages(['whatsapp' => 'Tamu dengan nama dan nomor WhatsApp ini sudah terdaftar.']);
        }
    }

    private function authorizeGuest(Invitation $invitation, InvitationGuest $guest): void
    {
        Gate::authorize('update', $invitation);
        abort_unless($guest->invitation_id === $invitation->id, 404);
    }

    /**
     * @return Collection<int, InvitationGuest>
     */
    private function filteredGuests(Invitation $invitation, array $filters): Collection
    {
        return $invitation->guests()
            ->with('invitation')
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('whatsapp', 'like', '%'.$search.'%')
                    ->orWhere('group_name', 'like', '%'.$search.'%'));
            })
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['rsvp'] ?? null, fn ($query, $status) => $query->where('rsvp_status', $status))
            ->when($filters['delivery'] ?? null, fn ($query, $status) => $query->where('delivery_status', $status))
            ->orderBy('name')
            ->get();
    }

    private function importSessionKey(string $batch): string
    {
        return 'guest_import_'.$batch;
    }
}
