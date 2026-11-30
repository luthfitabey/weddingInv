<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin';

    protected $description = 'Create an active super-admin using hidden interactive password prompts';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal so the password is not exposed in shell history.');

            return self::FAILURE;
        }

        if (! Permission::query()->where('guard_name', 'web')->exists()) {
            $this->error('Run the production-safe database seeder before creating the first super-admin.');

            return self::FAILURE;
        }

        $attributes = [
            'name' => trim((string) $this->ask('Name')),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
        ];
        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');
        $passwordValidator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()]],
        );
        if ($passwordValidator->fails()) {
            $this->error($passwordValidator->errors()->first());

            return self::FAILURE;
        }

        if (! $this->confirm('Create this active, email-verified super-admin account?', false)) {
            $this->warn('Super-admin creation cancelled.');

            return self::SUCCESS;
        }

        $user = DB::transaction(function () use ($attributes, $password): User {
            $role = Role::findOrCreate('super-admin', 'web');
            $role->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

            $user = User::query()->create([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($role);

            return $user;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Log::notice('Super-admin account bootstrapped from the console.', ['user_id' => $user->id]);
        $this->info("Super-admin account created for {$user->email}.");

        return self::SUCCESS;
    }
}
