<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;
use Modules\User\Models\Permission;
use Modules\User\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $permissions = [
            // User administration
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.deactivate',
            'users.assign_roles',

            'roles.view',
            'permissions.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $allPermissions = Permission::where(
            'guard_name',
            'web'
        )->pluck('name')->all();

        $rolePermissions = [
            'super_admin' => $allPermissions,

            'admin' => [
                'users.view',
                'users.create',
                'users.update',
                'users.deactivate',
                'users.assign_roles',
            ],
        ];

        foreach ($rolePermissions as $roleName => $rolePermissionNames) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($rolePermissionNames);
        }

        $registrar->forgetCachedPermissions();
    }
}
