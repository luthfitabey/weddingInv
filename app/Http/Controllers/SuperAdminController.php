<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\FinancialAccount;
use App\Models\FinancialExpense;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use App\Services\AuditActivityLogger;
use App\Services\FinancialLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminController extends Controller
{
    public function __construct(
        private readonly AuditActivityLogger $audit,
        private readonly FinancialLedgerService $ledger,
    ) {}

    public function roles(): View
    {
        return view('super.roles.index', [
            'roles' => Role::query()->with('permissions')->withCount('users')->orderBy('name')->get(),
            'permissions' => Permission::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'assignableRoles' => Role::query()->where('guard_name', 'web')->where('name', '!=', 'super-admin')->orderBy('name')->get(),
            'users' => User::query()->whereDoesntHave('roles', fn ($query) => $query->where('name', 'super-admin'))
                ->with('roles')->latest()->paginate(20, ['*'], 'users'),
            'protectedRole' => 'super-admin',
        ]);
    }

    public function assignUserRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->hasRole('super-admin'), 403, 'Akun super-admin tidak dapat diubah.');
        $attributes = $request->validate([
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);
        if ($attributes['role'] === 'super-admin') {
            throw ValidationException::withMessages(['role' => 'Role super-admin tidak dapat diberikan melalui assignment ini.']);
        }
        $oldRoles = $user->getRoleNames()->all();
        $user->syncRoles([$attributes['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->record($request->user(), 'super.users.role.assign', User::class, $user->id, [
            'old_roles' => implode(',', $oldRoles),
            'new_role' => $attributes['role'],
        ], $request);

        return back()->with('success', 'Role pengguna berhasil diperbarui.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9-]*$/', Rule::unique('roles', 'name')->where('guard_name', 'web')],
            'permissions' => ['nullable', 'array', 'max:100'],
            'permissions.*' => ['required', 'string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
        if (in_array($attributes['name'], ['super-admin', 'admin', 'accounting', 'user'], true)) {
            throw ValidationException::withMessages(['name' => 'Nama role bawaan telah dilindungi.']);
        }
        $role = Role::query()->create(['name' => $attributes['name'], 'guard_name' => 'web']);
        $role->syncPermissions($attributes['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->record($request->user(), 'super.roles.create', Role::class, $role->id, [
            'role' => $role->name,
            'permission_count' => count($attributes['permissions'] ?? []),
            'permissions' => implode(',', $attributes['permissions'] ?? []),
        ], $request);

        return back()->with('success', 'Role berhasil dibuat.');
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $this->guardSuperAdminRole($role);
        $attributes = $request->validate([
            'permissions' => ['nullable', 'array', 'max:100'],
            'permissions.*' => ['required', 'string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
        DB::transaction(function () use ($role, $attributes, $request): void {
            $locked = Role::query()->whereKey($role->id)->lockForUpdate()->firstOrFail();
            $locked->syncPermissions($attributes['permissions'] ?? []);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->audit->record($request->user(), 'super.roles.permissions.update', Role::class, $locked->id, [
                'role' => $locked->name,
                'permission_count' => count($attributes['permissions'] ?? []),
                'permissions' => implode(',', $attributes['permissions'] ?? []),
            ], $request);
        });

        return back()->with('success', 'Permission role diperbarui.');
    }

    public function renameRole(Request $request, Role $role): RedirectResponse
    {
        $this->guardSuperAdminRole($role);
        if (in_array($role->name, ['admin', 'accounting', 'user'], true)) {
            throw ValidationException::withMessages(['name' => 'Nama role bawaan tidak dapat diubah.']);
        }
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9-]*$/', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role)],
        ]);
        $oldName = $role->name;
        $role->update(['name' => $attributes['name']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->record($request->user(), 'super.roles.rename', Role::class, $role->id, [
            'old_name' => $oldName,
            'new_name' => $role->name,
        ], $request);

        return back()->with('success', 'Nama role diperbarui.');
    }

    public function destroyRole(Request $request, Role $role): RedirectResponse
    {
        $this->guardSuperAdminRole($role);
        if (in_array($role->name, ['admin', 'accounting', 'user'], true) || $role->users()->exists()) {
            throw ValidationException::withMessages(['role' => 'Role bawaan atau role yang masih digunakan tidak dapat dihapus.']);
        }
        $name = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->record($request->user(), 'super.roles.delete', Role::class, $role->id, ['role' => $name], $request);

        return back()->with('success', 'Role berhasil dihapus.');
    }

    public function admins(Request $request): View
    {
        $users = User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'accounting']))
            ->with('roles')->when($request->query('search'), fn ($query, $search) => $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
            }))->latest()->paginate(25)->withQueryString();

        return view('super.admins.index', compact('users'));
    }

    public function adminActivity(User $user): View
    {
        $this->guardAdminTarget($user);

        return view('super.admins.activity', [
            'admin' => $user,
            'logs' => AdminActivityLog::query()->with('actor')
                ->where(fn ($query) => $query->where('actor_id', $user->id)->orWhere('subject_user_id', $user->id))
                ->latest()->paginate(30),
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'accounting'])],
        ]);
        $user = DB::transaction(function () use ($attributes): User {
            $user = User::query()->create([
                'name' => $attributes['name'],
                'email' => Str::lower($attributes['email']),
                'whatsapp' => $attributes['whatsapp'] ?? null,
                'password' => Hash::make(Str::random(48)),
                'is_active' => true,
            ]);
            $user->assignRole($attributes['role']);

            return $user;
        });
        $user->sendEmailVerificationNotification();
        Password::sendResetLink(['email' => $user->email]);
        $this->audit->record($request->user(), 'super.admins.create', User::class, $user->id, [
            'role' => $attributes['role'],
        ], $request);

        return back()->with('success', 'Akun dibuat. Tautan verifikasi dan reset kata sandi dikirim melalui email.');
    }

    public function updateAdmin(Request $request, User $user): RedirectResponse
    {
        $this->guardAdminTarget($user);
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'accounting'])],
            'is_active' => ['required', 'boolean'],
        ]);
        [$updatedUser, $emailChanged] = DB::transaction(function () use ($user, $attributes, $request): array {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->guardAdminTarget($locked);
            $emailChanged = $locked->email !== Str::lower($attributes['email']);
            $locked->update([
                'name' => $attributes['name'],
                'email' => Str::lower($attributes['email']),
                'whatsapp' => $attributes['whatsapp'] ?? null,
                'is_active' => $attributes['is_active'],
            ]);
            if ($emailChanged) {
                $locked->forceFill(['email_verified_at' => null])->save();
            }
            $oldRoles = $locked->getRoleNames()->all();
            $locked->syncRoles([$attributes['role']]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->audit->record($request->user(), 'super.admins.update', User::class, $locked->id, [
                'previous_roles' => implode(',', $oldRoles),
                'role' => $attributes['role'],
                'is_active' => (bool) $attributes['is_active'],
                'email_changed' => $emailChanged,
            ], $request);

            return [$locked, $emailChanged];
        });
        if ($emailChanged) {
            $updatedUser->sendEmailVerificationNotification();
        }

        return back()->with('success', 'Akun admin diperbarui.');
    }

    public function sendAdminPasswordReset(Request $request, User $user): RedirectResponse
    {
        $this->guardAdminTarget($user);
        Password::sendResetLink(['email' => $user->email]);
        $this->audit->record($request->user(), 'super.admins.password-reset', User::class, $user->id, [], $request);

        return back()->with('success', 'Tautan reset kata sandi dikirim bila alamat email dapat menerima email.');
    }

    public function withdrawals(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'processing', 'paid'])]])['status'] ?? null;

        return view('super.withdrawals.index', [
            'withdrawals' => Withdrawal::query()->with(['requester', 'approver', 'processor', 'history.actor'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest()->paginate(25)->withQueryString(),
            'filters' => compact('status'),
        ]);
    }

    public function expenses(): View
    {
        return view('super.expenses.index', [
            'expenses' => FinancialExpense::query()->with(['creator', 'journal'])
                ->where('status', 'pending')->latest()->paginate(25),
        ]);
    }

    public function approveWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $attributes = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->transitionWithdrawal($request, $withdrawal, 'pending', 'approved', $attributes['note'] ?? null);

        return back()->with('success', 'Penarikan disetujui.');
    }

    public function rejectWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $attributes = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->transitionWithdrawal($request, $withdrawal, 'pending', 'rejected', $attributes['note']);

        return back()->with('success', 'Penarikan ditolak dan saldo tersedia kembali.');
    }

    public function processWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $attributes = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->transitionWithdrawal($request, $withdrawal, 'approved', 'processing', $attributes['note'] ?? null);

        return back()->with('success', 'Penarikan ditandai sedang diproses.');
    }

    public function payWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        $attributes = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $path = $request->file('proof')->store('financial/withdrawals', 'local');
        try {
            DB::transaction(function () use ($request, $withdrawal, $attributes, $path): void {
                $locked = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
                FinancialAccount::query()->where('code', '1000')->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'processing') {
                    throw ValidationException::withMessages(['withdrawal' => 'Hanya penarikan processing yang dapat ditandai paid.']);
                }
                if ($this->ledger->balance('1000') < $locked->amount) {
                    throw ValidationException::withMessages(['withdrawal' => 'Saldo kas tidak cukup untuk menyelesaikan penarikan.']);
                }
                $journal = $this->ledger->postWithdrawal($locked, $request->user());
                $locked->update([
                    'status' => 'paid',
                    'processed_by' => $request->user()->id,
                    'paid_at' => now(),
                    'proof_path' => $path,
                    'financial_journal_id' => $journal->id,
                    'approval_note' => $attributes['note'] ?? $locked->approval_note,
                ]);
                $this->withdrawalHistory($locked, $request->user()->id, 'processing', 'paid', $attributes['note'] ?? null);
                $this->audit->record($request->user(), 'super.withdrawals.paid', Withdrawal::class, $locked->id, [
                    'amount' => $locked->amount,
                    'journal_id' => $journal->id,
                ], $request);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Penarikan dibayar dan jurnal pengeluaran telah diposting.');
    }

    public function withdrawalProof(Withdrawal $withdrawal): StreamedResponse
    {
        abort_unless($withdrawal->status === 'paid' && $withdrawal->proof_path
            && Storage::disk('local')->exists($withdrawal->proof_path), 404);

        return Storage::disk('local')->download($withdrawal->proof_path, 'bukti-'.$withdrawal->withdrawal_number.'.'.pathinfo($withdrawal->proof_path, PATHINFO_EXTENSION));
    }

    public function expenseDecision(Request $request, FinancialExpense $expense, string $decision): RedirectResponse
    {
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);
        $attributes = $request->validate([
            'note' => [$decision === 'reject' ? 'required' : 'nullable', 'string', $decision === 'reject' ? 'min:5' : 'max:1000', 'max:1000'],
        ]);
        DB::transaction(function () use ($request, $expense, $decision, $attributes): void {
            $locked = FinancialExpense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['expense' => 'Pengeluaran sudah diproses.']);
            }
            if ($decision === 'approve') {
                $journal = $this->ledger->postExpense($locked, $request->user());
                $locked->update(['decision_note' => $attributes['note'] ?? null]);
                $context = ['amount' => $locked->amount, 'journal_id' => $journal->id];
            } else {
                $locked->update([
                    'status' => 'rejected',
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'decision_note' => $attributes['note'],
                ]);
                $context = ['amount' => $locked->amount];
            }
            $this->audit->record($request->user(), 'super.expenses.'.$decision, FinancialExpense::class, $locked->id, $context, $request);
        });

        return back()->with('success', 'Keputusan pengeluaran berhasil dicatat.');
    }

    public function audit(): View
    {
        return view('super.audit.index', [
            'logs' => AdminActivityLog::query()->with('actor')->latest()->paginate(40),
        ]);
    }

    public function security(): View
    {
        $sessionsSupported = config('session.driver') === 'database' && Schema::hasTable(config('session.table'));
        $sessions = collect();
        if ($sessionsSupported) {
            $sessions = DB::table(config('session.table'))->whereNotNull('user_id')
                ->orderByDesc('last_activity')->limit(200)->get()
                ->map(fn ($session) => [
                    'fingerprint' => substr(hash('sha256', $session->id), 0, 16),
                    'user' => User::query()->find($session->user_id),
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => $session->last_activity,
                    'current' => hash_equals($session->id, request()->session()->getId()),
                ]);
        }
        $settings = Setting::query()->whereIn('key', ['security.login_attempts', 'security.login_decay_minutes'])->pluck('value', 'key');

        return view('super.security.index', [
            'sessionsSupported' => $sessionsSupported,
            'sessions' => $sessions,
            'failedLogins' => AdminActivityLog::query()->where('action', 'auth.login.failed')->latest()->paginate(30, ['*'], 'failures'),
            'attempts' => (int) ($settings['security.login_attempts'] ?? 5),
            'decayMinutes' => (int) ($settings['security.login_decay_minutes'] ?? 1),
        ]);
    }

    public function updateSecurity(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'login_attempts' => ['required', 'integer', 'min:3', 'max:10'],
            'login_decay_minutes' => ['required', 'integer', 'min:1', 'max:60'],
        ]);
        Setting::query()->updateOrCreate(['key' => 'security.login_attempts'], ['value' => (string) $attributes['login_attempts']]);
        Setting::query()->updateOrCreate(['key' => 'security.login_decay_minutes'], ['value' => (string) $attributes['login_decay_minutes']]);
        $this->audit->record($request->user(), 'super.security.settings.update', Setting::class, null, [
            'login_attempts' => $attributes['login_attempts'],
            'login_decay_minutes' => $attributes['login_decay_minutes'],
        ], $request);

        return back()->with('success', 'Batas percobaan masuk berhasil diperbarui.');
    }

    public function revokeSession(Request $request, string $fingerprint): RedirectResponse
    {
        abort_unless(config('session.driver') === 'database' && Schema::hasTable(config('session.table')), 404);
        $sessions = DB::table(config('session.table'))->whereNotNull('user_id')->get(['id', 'user_id']);
        $session = $sessions->first(fn ($row) => hash_equals(substr(hash('sha256', $row->id), 0, 16), $fingerprint));
        abort_unless($session, 404);
        abort_if(hash_equals($session->id, $request->session()->getId()), 403, 'Sesi yang sedang digunakan tidak dapat dicabut dari sini.');
        DB::table(config('session.table'))->where('id', $session->id)->delete();
        $this->audit->record($request->user(), 'super.security.session.revoke', User::class, (int) $session->user_id, [
            'fingerprint' => $fingerprint,
        ], $request);

        return back()->with('success', 'Sesi berhasil dicabut.');
    }

    private function guardSuperAdminRole(Role $role): void
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === 'super-admin', 403, 'Role super-admin dilindungi.');
    }

    private function guardAdminTarget(User $user): void
    {
        abort_if($user->hasRole('super-admin'), 403, 'Akun super-admin tidak dapat diubah dari pengelolaan admin.');
        abort_unless($user->hasAnyRole(['admin', 'accounting']), 404);
    }

    private function transitionWithdrawal(Request $request, Withdrawal $withdrawal, string $from, string $to, ?string $note): void
    {
        DB::transaction(function () use ($request, $withdrawal, $from, $to, $note): void {
            $locked = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== $from) {
                throw ValidationException::withMessages(['withdrawal' => 'Status penarikan telah berubah; muat ulang sebelum memproses.']);
            }
            $locked->update([
                'status' => $to,
                'approved_by' => $to === 'approved' || $to === 'rejected' ? $request->user()->id : $locked->approved_by,
                'approved_at' => in_array($to, ['approved', 'rejected'], true) ? now() : $locked->approved_at,
                'approval_note' => $note ?? $locked->approval_note,
            ]);
            $this->withdrawalHistory($locked, $request->user()->id, $from, $to, $note);
            $this->audit->record($request->user(), 'super.withdrawals.'.$to, Withdrawal::class, $locked->id, [
                'amount' => $locked->amount,
                'previous_status' => $from,
                'new_status' => $to,
            ], $request);
        });
    }

    private function withdrawalHistory(Withdrawal $withdrawal, ?int $actorId, ?string $from, string $to, ?string $note): void
    {
        WithdrawalStatusHistory::query()->create([
            'withdrawal_id' => $withdrawal->id,
            'actor_id' => $actorId,
            'previous_status' => $from,
            'new_status' => $to,
            'note' => $note,
        ]);
    }
}
