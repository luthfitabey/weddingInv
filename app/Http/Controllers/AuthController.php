<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Services\AccessService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('mockup.public.auth-login');
    }

    public function showRegister(): View
    {
        $legalPagesPublished = Page::query()
            ->whereIn('slug', ['terms', 'privacy'])
            ->where('is_published', true)
            ->where('content', '!=', Page::LEGAL_DRAFT_PLACEHOLDER)
            ->count() === 2;

        return view('mockup.public.auth-register', compact('legalPagesPublished'));
    }

    public function showForgotPassword(): View
    {
        return view('mockup.public.auth-forgot');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^(?=.*\d)[0-9+\s().-]+$/'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'terms' => ['accepted'],
        ]);

        $user = User::query()->create([
            'name' => $attributes['name'],
            'email' => Str::lower($attributes['email']),
            'whatsapp' => $attributes['whatsapp'],
            'password' => $attributes['password'],
            'is_active' => true,
        ]);
        $user->assignRole(Role::findOrCreate('user', 'web'));

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }

    public function login(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = Str::transliterate(Str::lower($attributes['email']).'|'.$request->ip());
        $maxAttempts = (int) Setting::query()->where('key', 'security.login_attempts')->value('value');
        $maxAttempts = $maxAttempts >= 3 && $maxAttempts <= 10 ? $maxAttempts : 5;
        $decayMinutes = (int) Setting::query()->where('key', 'security.login_decay_minutes')->value('value');
        $decayMinutes = $decayMinutes >= 1 && $decayMinutes <= 60 ? $decayMinutes : 1;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.', [
                    'seconds' => RateLimiter::availableIn($key),
                ]),
            ]);
        }

        if (! Auth::attempt([
            'email' => Str::lower($attributes['email']),
            'password' => $attributes['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::hit($key, $decayMinutes * 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        Password::sendResetLink(['email' => Str::lower($request->string('email')->toString())]);

        return back()->with('status', 'Jika alamat email tersebut terdaftar, tautan reset kata sandi akan segera dikirim.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            [
                'email' => Str::lower($attributes['email']),
                'password' => $attributes['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $attributes['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    public function verificationNotice(): View|RedirectResponse
    {
        if (request()->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru telah dikirim.');
    }

    public function dashboard(): RedirectResponse
    {
        $user = request()->user();
        $routes = [
            'super-admin' => 'dashboard.super-admin',
            'admin' => 'dashboard.admin',
            'accounting' => 'dashboard.accounting',
            'user' => 'dashboard.user',
        ];

        foreach ($routes as $role => $route) {
            if ($user->hasRole($role)) {
                return redirect()->route($route);
            }
        }

        abort(403, 'Akun ini belum memiliki role dashboard.');
    }

    public function userDashboard(AccessService $access): View
    {
        $user = request()->user();
        $invitations = $user->invitations()
            ->with(['template:id,name,slug'])
            ->withCount('guests')
            ->latest()
            ->limit(5)
            ->get();
        $subscriptions = UserPackageSubscription::query()
            ->active()
            ->with(['package.features', 'order.items'])
            ->where('user_id', $user->id)
            ->latest('started_at')
            ->get();
        $subscriptionHistory = UserPackageSubscription::query()
            ->with(['package.features', 'order.items', 'order.payment'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(20)
            ->get();
        $orders = Order::query()
            ->with(['items', 'payment'])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('mockup.user.dashboard', [
            'invitations' => $invitations,
            'templates' => $access->accessibleTemplates($user->id),
            'subscriptions' => $subscriptions,
            'subscriptionHistory' => $subscriptionHistory,
            'activeSubscription' => $subscriptions->first(),
            'orders' => $orders,
            'invitationCount' => $user->invitations()->count(),
            'guestCount' => $user->invitations()->withCount('guests')->get()->sum('guests_count'),
        ]);
    }
}
