<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Workout routines (MVP 07): a routine belongs to one user (C42), holds an
 * ordered list of catalogue exercises (C44), each with per-set targets (C43).
 * Routines are deactivated, never deleted; routine exercises soft-delete.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['owner_id', 'name']);
            $table->index('is_active');
        });

        Schema::create('routine_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_id')->constrained('routines');
            $table->foreignId('exercise_id')->constrained('exercises');
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('rest_seconds')->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['routine_id', 'position']);
        });

        Schema::create('routine_exercise_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_exercise_id')->constrained('routine_exercises');
            $table->unsignedTinyInteger('set_number');
            $table->unsignedSmallInteger('target_reps')->nullable();
            $table->decimal('target_weight', 6, 2)->nullable(); // lb (C26)
            $table->unsignedInteger('target_duration_seconds')->nullable();
            $table->unsignedInteger('target_distance_m')->nullable();
            $table->timestamps();

            $table->unique(['routine_exercise_id', 'set_number']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('routine_exercise_sets');
        Schema::dropIfExists('routine_exercises');
        Schema::dropIfExists('routines');
    }
};
