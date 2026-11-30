<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    private const ROLE_NAMES = ['super-admin', 'admin', 'accounting'];

    public static function hasAnyCredentials(): bool
    {
        return collect(config('seeding.initial_users', []))->contains(
            fn (array $account): bool => filled($account['email'] ?? null) || filled($account['password'] ?? null)
        );
    }

    public function run(): void
    {
        $accounts = config('seeding.initial_users', []);
        $missing = [];

        foreach (self::ROLE_NAMES as $roleName) {
            foreach (['email', 'password'] as $field) {
                if (! filled($accounts[$roleName][$field] ?? null)) {
                    $missing[] = 'APP_SEED_'.strtoupper(str_replace('-', '_', $roleName)).'_'.strtoupper($field);
                }
            }
        }

        if ($missing !== []) {
            throw new RuntimeException('Set all required initial-account environment variables before running UserSeeder: '.implode(', ', $missing));
        }

        $errors = [];
        $emails = [];
        foreach (self::ROLE_NAMES as $roleName) {
            $account = $accounts[$roleName];
            $validator = Validator::make($account, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
            ]);

            if ($validator->fails()) {
                $errors[] = $roleName.': '.$validator->errors()->first();
            }

            $emails[] = mb_strtolower(trim((string) $account['email']));
        }

        if (count(array_unique($emails)) !== count($emails)) {
            $errors[] = 'Each initial role account must have a different email address.';
        }

        if ($errors !== []) {
            throw new RuntimeException('Initial account configuration is invalid: '.implode(' ', $errors));
        }

        DB::transaction(function () use ($accounts): void {
            foreach (self::ROLE_NAMES as $roleName) {
                $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
                if (! $role) {
                    throw new RuntimeException('Run RolePermissionSeeder before UserSeeder.');
                }

                $account = $accounts[$roleName];
                $user = User::query()->firstOrCreate(
                    ['email' => mb_strtolower(trim($account['email']))],
                    [
                        'name' => trim($account['name']),
                        'password' => Hash::make($account['password']),
                        'is_active' => true,
                    ]
                );

                if ($user->wasRecentlyCreated) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                    $user->assignRole($role);
                } elseif (! $user->hasRole($role)) {
                    throw new RuntimeException(
                        "Configured {$roleName} email already belongs to an account without that role; refusing to promote an existing user."
                    );
                }
            }
        });
    }
}
