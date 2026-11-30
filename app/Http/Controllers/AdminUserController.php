<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'suspended'])],
        ]);
        $query = User::query()->with('roles');

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('whatsapp', 'like', '%'.$search.'%'));
        }

        $query->when($filters['role'] ?? null, fn ($builder, $role) => $builder->role($role))
            ->when(($filters['status'] ?? null) === 'active', fn ($builder) => $builder->where('is_active', true)->whereNull('suspended_at'))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($builder) => $builder->where('is_active', false)->whereNull('suspended_at'))
            ->when(($filters['status'] ?? null) === 'suspended', fn ($builder) => $builder->whereNotNull('suspended_at'));

        return view('admin.users.index', [
            'users' => $query->latest()->paginate(25)->withQueryString(),
            'filters' => $filters,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function show(User $user): View
    {
        $this->authorizeTarget($user);

        return view('admin.users.show', [
            'user' => $user->load('roles'),
            'orders' => Order::query()->with(['items', 'payment'])->where('user_id', $user->id)->latest()->paginate(10, ['*'], 'orders'),
            'invitations' => $user->invitations()->with('template')->latest()->paginate(10, ['*'], 'invitations'),
            'activity' => AdminActivityLog::query()->with('actor')->where('subject_user_id', $user->id)->latest()->paginate(15, ['*'], 'activity'),
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTarget($user);
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['action' => 'Anda tidak dapat mengubah status akun sendiri.']);
        }

        $attributes = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'suspend'])],
            'reason' => ['required_if:action,suspend', 'nullable', 'string', 'max:500'],
        ]);
        $user->update(match ($attributes['action']) {
            'activate' => ['is_active' => true, 'suspended_at' => null, 'suspension_reason' => null],
            'suspend' => ['is_active' => false, 'suspended_at' => now(), 'suspension_reason' => $attributes['reason']],
            default => ['is_active' => false, 'suspended_at' => null, 'suspension_reason' => null],
        });

        return back()->with('success', 'Status akun berhasil diperbarui.');
    }

    public function sendPasswordReset(User $user): RedirectResponse
    {
        $this->authorizeTarget($user);
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return back()->with('success', 'Tautan reset kata sandi dikirim melalui email.');
    }

    private function authorizeTarget(User $user): void
    {
        if ($user->hasRole('super-admin') && ! request()->user()->hasRole('super-admin')) {
            abort(403);
        }
    }
}
