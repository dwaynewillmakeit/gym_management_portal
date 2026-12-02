<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client ↔ trainer assignments (decisions C33, R28). A row is current while
 * ended_on is null. Ended, never deleted, so the history is kept.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('client_trainer_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('trainer_profile_id')->constrained('trainer_profiles');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->string('end_reason', 255)->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['client_id', 'ended_on']);
            $table->index(['trainer_profile_id', 'ended_on']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('client_trainer_assignments');
    }
};
