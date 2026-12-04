<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\User\Models\Role;
use Modules\User\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'              => 'Super Admin',
                'email'             => 'superadmin@gmail.com',
                'email_verified_at' => now(),
                'password'          => 'pass',
                'role'              => 'super_admin',
            ],
            [
                'name'              => 'Admin User',
                'email'             => 'admin@gmail.com',
                'email_verified_at' => now(),
                'password'          => 'pass',
                'role'              => 'admin',
            ],
        ];

        foreach ($users as $data) {
            $roleName = $data['role'];
            unset($data['role']);

            /** @var User $user */
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                $data,
            );

            // firstOrCreate on your module's Role — not Spatie's base model.
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
            );

            // syncRoles accepts role names or Role instances.
            // Passing the instance avoids a second lookup by name.
            $user->syncRoles([$role]);
        }
    }
}