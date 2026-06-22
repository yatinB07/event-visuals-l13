<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a plain B-tree index on events.type so type-filtered list queries
     * (e.g. WHERE type = 'concert') do not require a full table scan.
     *
     * events.location_label already has an index from the location-columns migration.
     *
     * Known limitation: free-text search on payload->name (JSON column, LIKE %…%)
     * cannot be covered by a standard B-tree index and will remain a sequential scan
     * until a full-text search solution (e.g. MySQL FULLTEXT, Postgres tsvector,
     * or an external search engine) is introduced.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->index('type', 'events_type_index');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_type_index');
        });
    }
};
