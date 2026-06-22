<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Separate indexes on latitude and longitude support bounding-box
            // WHERE latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ? queries
            // at scale (the planner can use either column's index independently).
            $table->index('latitude', 'events_latitude_index');
            $table->index('longitude', 'events_longitude_index');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_latitude_index');
            $table->dropIndex('events_longitude_index');
        });
    }
};
