<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $permissionNames = [
            'dashboard.view',
            'users.view', 'users.manage',
            'templates.view', 'templates.manage',
            'music.manage',
            'packages.manage', 'vouchers.manage',
            'orders.view', 'orders.manage', 'payments.verify',
            'cms.manage', 'settings.manage',
            'accounting.view', 'accounting.manage',
            'withdrawals.approve', 'withdrawals.manage',
            'security.manage', 'audit.view',
        ];

        foreach ($permissionNames as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $assignments = [
            'admin' => [
                'dashboard.view', 'users.view', 'users.manage',
                'templates.view', 'templates.manage', 'music.manage', 'packages.manage',
                'vouchers.manage', 'orders.view', 'orders.manage',
                'payments.verify', 'cms.manage', 'settings.manage', 'audit.view',
            ],
            'accounting' => [
                'accounting.view', 'accounting.manage', 'withdrawals.manage',
            ],
        ];

        $roleNames = ['super-admin', 'admin', 'accounting', 'user'];
        foreach ($roleNames as $roleName) {
            $existing = Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists();
            $role = Role::findOrCreate($roleName, 'web');

            if ($roleName === 'super-admin') {
                $role->givePermissionTo(Permission::query()->where('guard_name', 'web')->get());
            } elseif ($roleName === 'admin') {
                $role->givePermissionTo($existing
                    ? ['templates.view', 'templates.manage', 'music.manage']
                    : $assignments[$roleName]);
            } elseif (! $existing && isset($assignments[$roleName])) {
                $role->givePermissionTo($assignments[$roleName]);
            }
        }

        $registrar->forgetCachedPermissions();
    }
}
