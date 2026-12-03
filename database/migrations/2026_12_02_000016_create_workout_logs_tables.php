<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Individual workout logs (MVP 10): what a client actually did, per exercise
 * and set, with the plan's targets copied alongside (R44). Logs soft-delete;
 * exercise and set rows are replaced when a log is saved. A log started from a
 * session marks it completed (C55; `training_sessions.status` is a string).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('training_plan_id')->nullable()->constrained('training_plans');
            $table->foreignId('training_plan_workout_id')->nullable()->constrained('training_plan_workouts');
            $table->foreignId('training_session_id')->nullable()->constrained('training_sessions');
            $table->date('performed_on');
            $table->string('name', 100);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'performed_on']);
            $table->index('training_session_id');
        });

        Schema::create('workout_log_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_log_id')->constrained('workout_logs');
            $table->foreignId('exercise_id')->constrained('exercises');
            $table->foreignId('training_plan_exercise_id')->nullable()->constrained('training_plan_exercises');
            $table->unsignedSmallInteger('position');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['workout_log_id', 'position']);
            $table->index('exercise_id');
        });

        Schema::create('workout_log_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_log_exercise_id')->constrained('workout_log_exercises');
            $table->unsignedSmallInteger('set_number');
            $table->unsignedSmallInteger('reps')->nullable();
            $table->decimal('weight', 6, 2)->nullable(); // lb
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->unsignedSmallInteger('target_reps')->nullable();
            $table->decimal('target_weight', 6, 2)->nullable();
            $table->unsignedInteger('target_duration_seconds')->nullable();
            $table->unsignedInteger('target_distance_m')->nullable();
            $table->timestamps();

            $table->index(['workout_log_exercise_id', 'set_number']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('workout_log_sets');
        Schema::dropIfExists('workout_log_exercises');
        Schema::dropIfExists('workout_logs');
    }
};
