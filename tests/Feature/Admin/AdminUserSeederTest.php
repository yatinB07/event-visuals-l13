<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates exactly one admin user on first run', function () {
    $this->seed(AdminUserSeeder::class);

    expect(User::where('role', Role::Admin->value)->count())->toBe(1);
});

it('does not duplicate the admin when seeder is run twice', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::where('role', Role::Admin->value)->count())->toBe(1);
});

it('creates the admin with the configured email and admin role', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::where('email', config('events.admin.email'))->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(Role::Admin)
        ->and($admin->isAdmin())->toBeTrue();
});
