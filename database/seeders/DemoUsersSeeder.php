<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        // These accounts share a known password, so they are never created on a live site.
        if (app()->isProduction()) {
            return;
        }

        $password = Hash::make('password');

        $users = [
            ['email' => 'management1@school.test', 'name' => 'Management Authority 1', 'role' => 'management_1'],
            ['email' => 'management2@school.test', 'name' => 'Management Authority 2', 'role' => 'management_2'],
            ['email' => 'principal@school.test', 'name' => 'School Principal', 'role' => 'principal'],
            ['email' => 'it@school.test', 'name' => 'IT Operator', 'role' => 'it'],
            ['email' => 'accounts@school.test', 'name' => 'Accountant', 'role' => 'accountant'],
            ['email' => 'office@school.test', 'name' => 'Office Admin', 'role' => 'office'],
            ['email' => 'teacher@school.test', 'name' => 'Class Teacher', 'role' => 'teacher'],
            ['email' => 'parent@school.test', 'name' => 'Demo Parent', 'role' => 'parent'],
        ];

        foreach ($users as $row) {
            $roleId = Role::query()->where('code', $row['role'])->value('id');

            User::query()->firstOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'role_id' => $roleId,
                    'password' => $password,
                    'is_active' => true,
                    'locale' => 'en',
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
