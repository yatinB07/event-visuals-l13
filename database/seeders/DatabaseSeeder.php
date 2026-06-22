<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Defaults to 1,250,000 events (≈2.5 GB; ~3s first listing load on a
        // laptop). Override with SEED_ROWS, e.g. SEED_ROWS=50000 php artisan db:seed
        $this->call(EventSeeder::class);

        // Seed realistic attendee data so availability is count-driven and the
        // admin dashboard shows real registration/confirmation/reminder totals.
        $this->call(EventAttendeeSeeder::class);
    }
}
