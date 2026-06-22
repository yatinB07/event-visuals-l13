<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests hitting an admin route to the login page', function () {
    $this->withoutVite()
        ->get(route('admin.events.index'))
        ->assertRedirect(route('login'));
});

it('returns 403 for an authenticated non-admin user', function () {
    $user = User::factory()->create();

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('admin.events.index'))
        ->assertForbidden();
});

it('returns 200 for an authenticated admin user', function () {
    $admin = User::factory()->admin()->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('admin.events.index'))
        ->assertOk();
});
