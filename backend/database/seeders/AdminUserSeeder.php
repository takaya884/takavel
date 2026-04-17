<?php

declare(strict_types=1);

namespace Database\Seeders;

use IdentityAccess\Infrastructure\Persistence\Eloquent\UserEloquent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['email' => 'admin',  'name' => 'Administrator', 'password' => 'admin',  'role' => 'admin'],
            ['email' => 'editor', 'name' => 'Editor',        'password' => 'editor', 'role' => 'editor'],
            ['email' => 'viewer', 'name' => 'Viewer',        'password' => 'viewer', 'role' => 'viewer'],
        ];

        foreach ($users as $u) {
            UserEloquent::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'              => $u['name'],
                    'password'          => Hash::make($u['password']),
                    'role'              => $u['role'],
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
