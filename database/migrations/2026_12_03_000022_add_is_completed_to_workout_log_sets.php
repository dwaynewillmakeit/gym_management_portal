<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "Done" tick on each logged set (C93). Nullable: null means not recorded
 * (logs saved before this change and group logs, R60). Existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workout_log_sets', function (Blueprint $table) {
            $table->boolean('is_completed')->nullable()->after('distance_m');
        });
    }

    public function down(): void
    {
        Schema::table('workout_log_sets', function (Blueprint $table) {
            $table->dropColumn('is_completed');
        });
    }
};
