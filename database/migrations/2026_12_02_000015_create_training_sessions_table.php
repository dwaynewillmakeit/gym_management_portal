<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training sessions (MVP 09): scheduled against a training plan, with a
 * trainer, a local date and HH:MM start / end times (R41). Cancelled, never
 * deleted. Weekly repeats share a series id (C52).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_plan_id')->constrained('training_plans');
            $table->foreignId('training_plan_workout_id')->nullable()->constrained('training_plan_workouts');
            $table->foreignId('trainer_profile_id')->constrained('trainer_profiles');
            $table->date('session_date');
            $table->string('start_time', 5); // HH:MM, gym local time
            $table->string('end_time', 5);
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('status', 20)->default('scheduled'); // scheduled | cancelled
            $table->string('notes', 500)->nullable();
            $table->string('series_id', 36)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['session_date', 'status']);
            $table->index(['trainer_profile_id', 'session_date']);
            $table->index(['training_plan_id', 'session_date']);
            $table->index('series_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('training_sessions');
    }
};
