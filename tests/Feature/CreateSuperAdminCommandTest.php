<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_interactive_bootstrap_creates_verified_super_admin_without_plaintext_password_storage(): void
    {
        Permission::findOrCreate('security.manage', 'web');

        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Name', 'Production Operator')
            ->expectsQuestion('Email', 'operator@example.test')
            ->expectsQuestion('Password (minimum 12 characters)', 'StrongPassword123!')
            ->expectsQuestion('Confirm password', 'StrongPassword123!')
            ->expectsConfirmation('Create this active, email-verified super-admin account?', 'yes')
            ->expectsOutputToContain('Super-admin account created for operator@example.test.')
            ->assertExitCode(0);

        $user = User::query()->where('email', 'operator@example.test')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('StrongPassword123!', $user->password));
        $this->assertTrue($user->hasRole('super-admin'));
        $this->assertTrue($user->hasPermissionTo('security.manage'));
    }
}
