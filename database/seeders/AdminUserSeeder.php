<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => config('events.admin.email')],
            [
                'name' => 'Admin',
                'password' => Hash::make((string) config('events.admin.password')),
                'role' => Role::Admin,
                'email_verified_at' => now(),
            ]
        );
    }
}
