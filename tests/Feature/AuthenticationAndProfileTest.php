<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin', 'accounting', 'user'] as $name) {
            Role::findOrCreate($name, 'web');
        }
    }

    public function test_registration_creates_active_user_with_user_role_and_sends_verification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Nadya Putri',
            'email' => 'Nadya@example.test',
            'whatsapp' => '+62 812 3456 7890',
            'password' => 'ExamplePass123',
            'password_confirmation' => 'ExamplePass123',
            'terms' => '1',
        ]);

        $user = User::query()->where('email', 'nadya@example.test')->firstOrFail();
        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('ExamplePass123', $user->password));
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('user'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Nadya Putri',
            'email' => 'taken@example.test',
            'whatsapp' => '+62 812 3456 7890',
            'password' => 'ExamplePass123',
            'password_confirmation' => 'ExamplePass123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_redirects_authenticated_user_and_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['email' => 'user@example.test']);
        $user->assignRole('user');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create(['email' => 'limited@example.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_logout_invalidates_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))
            ->assertRedirect(route('public.home'));

        $this->assertGuest();
    }

    public function test_user_dashboard_links_brand_to_landing_and_exposes_logout_form(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');

        $this->actingAs($user)
            ->get(route('invitation.index'))
            ->assertOk()
            ->assertSee('class="dashboard-brand" href="'.route('public.home').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('>Keluar</button>', false);
    }

    public function test_staff_dashboards_link_brand_to_landing_and_include_logout_form(): void
    {
        $staffRoutes = [
            ['admin', 'admin.dashboard', 'dashboard.view'],
            ['super-admin', 'super.roles.index', 'security.manage'],
            ['accounting', 'accounting.dashboard', 'accounting.view'],
        ];

        foreach ($staffRoutes as [$roleName, $routeName, $permissionName]) {
            $permission = Permission::findOrCreate($permissionName, 'web');
            Role::findByName($roleName, 'web')->givePermissionTo($permission);
            $user = User::factory()->create(['email_verified_at' => now()]);
            $user->assignRole($roleName);

            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('href="'.route('public.home').'"', false)
                ->assertSee('action="'.route('logout').'"', false)
                ->assertSee('type="submit"', false);
        }
    }

    public function test_forgot_password_uses_generic_response_and_sends_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', 'Jika alamat email tersebut terdaftar, tautan reset kata sandi akan segera dikirim.');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'Jika alamat email tersebut terdaftar, tautan reset kata sandi akan segera dikirim.');
    }

    public function test_password_reset_updates_password_using_broker_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.test']);
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewExamplePass123',
            'password_confirmation' => 'NewExamplePass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewExamplePass123', $user->fresh()->password));
    }

    public function test_email_verification_can_be_resent_and_signed_link_verifies_account(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->assignRole('user');

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($url)->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_login_dashboard_redirects_to_user_dashboard_for_assigned_role(): void
    {
        $targets = [
            'super-admin' => 'dashboard.super-admin',
            'admin' => 'admin.dashboard',
            'accounting' => 'dashboard.accounting',
            'user' => 'dashboard.user',
        ];

        foreach ($targets as $role => $route) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)->get(route('dashboard'))
                ->assertRedirect(route($route));
        }
    }

    public function test_admin_login_reaches_the_real_admin_dashboard(): void
    {
        Permission::findOrCreate('dashboard.view', 'web');
        Role::findByName('admin', 'web')->givePermissionTo('dashboard.view');
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        $this->followingRedirects()
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertSee('Total Template');
    }

    public function test_user_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get(route('dashboard.admin'))->assertForbidden();
    }

    public function test_profile_update_changes_contact_fields_but_cannot_change_role(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'profile@example.test']);
        $user->assignRole('user');

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'new-profile@example.test',
            'whatsapp' => '+62 811 2222 3333',
            'role' => 'admin',
        ])->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('new-profile@example.test', $user->email);
        $this->assertSame('+62 811 2222 3333', $user->whatsapp);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('user'));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_profile_photo_upload_stores_validated_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('profile.photo'), [
            'photo' => UploadedFile::fake()->image('profile.png'),
        ])->assertSessionHas('status');

        $user->refresh();
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    public function test_profile_photo_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))->post(route('profile.photo'), [
            'photo' => UploadedFile::fake()->create('document.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->profile_photo_path);
    }

    public function test_user_can_change_password_after_confirming_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'NewExamplePass123',
            'password_confirmation' => 'NewExamplePass123',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewExamplePass123', $user->fresh()->password));
    }
}
