<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training plans (MVP 08): a dated plan for one client or one training group
 * (C46) with ordered workouts (C48), each a copy of a routine's exercises and
 * set targets (C47). Everything soft-deletes; history is kept.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('training_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained('clients');
            $table->foreignId('training_group_id')->nullable()->constrained('training_groups');
            $table->string('name', 150);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'starts_on']);
            $table->index(['training_group_id', 'starts_on']);
        });

        Schema::create('training_plan_workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_id')->constrained('training_plans');
            $table->string('name', 150);
            $table->unsignedSmallInteger('position');
            $table->foreignId('source_routine_id')->nullable()->constrained('routines');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['training_plan_id', 'position']);
        });

        Schema::create('training_plan_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_workout_id')->constrained('training_plan_workouts');
            $table->foreignId('exercise_id')->constrained('exercises');
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('rest_seconds')->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['training_plan_workout_id', 'position']);
        });

        Schema::create('training_plan_exercise_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_exercise_id')->constrained('training_plan_exercises');
            $table->unsignedTinyInteger('set_number');
            $table->unsignedSmallInteger('target_reps')->nullable();
            $table->decimal('target_weight', 6, 2)->nullable(); // lb (C26)
            $table->unsignedInteger('target_duration_seconds')->nullable();
            $table->unsignedInteger('target_distance_m')->nullable();
            $table->timestamps();

            $table->unique(['training_plan_exercise_id', 'set_number'], 'tp_exercise_sets_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('training_plan_exercise_sets');
        Schema::dropIfExists('training_plan_exercises');
        Schema::dropIfExists('training_plan_workouts');
        Schema::dropIfExists('training_plans');
    }
};
