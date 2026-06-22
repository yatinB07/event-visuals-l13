<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add created_at index to event_attendees to support the registrations-over-time
     * window query (GROUP BY day WHERE created_at >= 30-day threshold).
     */
    public function up(): void
    {
        Schema::table('event_attendees', function (Blueprint $table): void {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('event_attendees', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });
    }
};
