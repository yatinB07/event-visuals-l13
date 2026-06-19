<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('location_label')->nullable()->after('longitude')->index();
            $table->string('timezone')->nullable()->after('location_label');

            $table->index(['status', 'created_time']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_time']);
            $table->dropIndex(['location_label']);
            $table->dropColumn(['location_label', 'timezone']);
        });
    }
};
