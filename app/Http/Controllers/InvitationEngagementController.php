<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Models\InvitationWish;
use App\Services\GuestSpreadsheetService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvitationEngagementController extends Controller
{
    public function __construct(private readonly GuestSpreadsheetService $spreadsheets) {}

    public function rsvps(Request $request, Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'attending', 'not_attending', 'maybe'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $query = $invitation->guests();
        $this->applyRsvpFilters($query, $filters);

        return view('mockup.user.rsvp', [
            'invitation' => $invitation,
            'guests' => $query->orderByDesc('rsvp_submitted_at')->orderBy('name')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'stats' => $this->rsvpStats($invitation),
        ]);
    }

    public function exportRsvps(Request $request, Invitation $invitation): StreamedResponse
    {
        Gate::authorize('view', $invitation);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'attending', 'not_attending', 'maybe'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->spreadsheets->downloadRsvps($invitation, $filters);
    }

    public function wishes(Request $request, Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $wishes = $invitation->wishes()->with('guest')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search): void {
                $builder->where('sender_name', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%');
            }))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('mockup.user.wishes', [
            'invitation' => $invitation,
            'wishes' => $wishes,
            'filters' => $filters,
            'stats' => [
                'total' => $invitation->wishes()->count(),
                'pending' => $invitation->wishes()->where('status', 'pending')->count(),
                'approved' => $invitation->wishes()->where('status', 'approved')->count(),
                'rejected' => $invitation->wishes()->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function moderateWish(Request $request, Invitation $invitation, InvitationWish $wish): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_unless($wish->invitation_id === $invitation->id, 404);
        $attributes = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $wish->update($attributes);

        return back()->with('success', 'Status ucapan berhasil diperbarui.');
    }

    public function deleteWish(Invitation $invitation, InvitationWish $wish): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        abort_unless($wish->invitation_id === $invitation->id, 404);
        $wish->delete();

        return back()->with('success', 'Ucapan berhasil dihapus.');
    }

    public function submitRsvp(Request $request, string $slug): RedirectResponse
    {
        $invitation = $this->publishedInvitation($slug);
        abort_unless($invitation->rsvp_enabled, 404);
        $statuses = $invitation->rsvp_maybe_enabled
            ? ['attending', 'not_attending', 'maybe']
            : ['attending', 'not_attending'];
        $attributes = $request->validate([
            'guest_token' => ['required', 'string', 'size:64'],
            'rsvp_name' => ['required', 'string', 'max:255'],
            'rsvp_status' => ['required', Rule::in($statuses)],
            'attendee_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'rsvp_message' => ['nullable', 'string', 'max:1000'],
        ]);
        $guest = $this->guestFromToken($invitation, $attributes['guest_token']);

        if ($attributes['rsvp_status'] === 'attending' && (int) ($attributes['attendee_count'] ?? 0) < 1) {
            throw ValidationException::withMessages([
                'attendee_count' => 'Jumlah yang hadir minimal satu orang.',
            ]);
        }

        $guest->forceFill([
            'rsvp_status' => $attributes['rsvp_status'],
            'attendee_count' => $attributes['rsvp_status'] === 'not_attending'
                ? 0
                : (int) ($attributes['attendee_count'] ?? 0),
            'rsvp_name' => $attributes['rsvp_name'],
            'rsvp_message' => $attributes['rsvp_message'] ?? null,
            'rsvp_submitted_at' => now(),
        ])->save();

        $customMessage = match ($attributes['rsvp_status']) {
            'attending' => $invitation->contents()->where('tab', 'rsvp')->first()?->data['attending_message'] ?? null,
            'not_attending' => $invitation->contents()->where('tab', 'rsvp')->first()?->data['not_attending_message'] ?? null,
            default => null,
        };

        return back()->with('rsvp_success', $customMessage ?: 'Konfirmasi kehadiran berhasil dikirim.');
    }

    public function submitWish(Request $request, string $slug): RedirectResponse
    {
        $invitation = $this->publishedInvitation($slug);
        abort_unless($invitation->wishes_enabled, 404);
        $attributes = $request->validate([
            'guest_token' => ['nullable', 'string', 'size:64'],
            'sender_name' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:1500'],
        ]);
        $guest = filled($attributes['guest_token'] ?? null)
            ? $this->guestFromToken($invitation, $attributes['guest_token'])
            : null;

        $invitation->wishes()->create([
            'guest_id' => $guest?->id,
            'sender_name' => $attributes['sender_name'],
            'message' => $attributes['message'],
            'status' => 'pending',
        ]);

        return back()->with('wish_success', 'Ucapan terkirim dan menunggu moderasi.');
    }

    private function publishedInvitation(string $slug): Invitation
    {
        return Invitation::query()
            ->where('slug', $slug)
            ->where('status', InvitationStatus::Published)
            ->firstOrFail();
    }

    private function guestFromToken(Invitation $invitation, string $token): InvitationGuest
    {
        return $invitation->guests()->where('token', $token)->firstOrFail();
    }

    private function rsvpStats(Invitation $invitation): array
    {
        $guests = $invitation->guests();
        $attendingInvites = (clone $guests)->where('rsvp_status', 'attending');
        $answered = (clone $guests)->whereIn('rsvp_status', ['attending', 'not_attending', 'maybe'])->count();
        $accepted = (clone $attendingInvites)->sum('attendee_count');

        return [
            'total' => (clone $guests)->count(),
            'attending' => $accepted,
            'attending_invites' => (clone $attendingInvites)->count(),
            'not_attending' => (clone $guests)->where('rsvp_status', 'not_attending')->count(),
            'maybe' => (clone $guests)->where('rsvp_status', 'maybe')->count(),
            'pending' => (clone $guests)->where('rsvp_status', 'pending')->count(),
            'answered' => $answered,
            'attendance_rate' => $answered > 0
                ? (int) round(((clone $attendingInvites)->count() / $answered) * 100)
                : 0,
        ];
    }

    private function applyRsvpFilters(HasMany $query, array $filters): void
    {
        $query
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('rsvp_status', $status))
            ->when($filters['search'] ?? null, fn ($builder, $search) => $builder->where(function ($nested) use ($search): void {
                $nested->where('name', 'like', '%'.$search.'%')
                    ->orWhere('rsvp_name', 'like', '%'.$search.'%')
                    ->orWhere('whatsapp', 'like', '%'.$search.'%');
            }));
    }
}
