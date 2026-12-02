<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trainer profile for a staff user (decisions R6, R26). Deactivated, never deleted. */
return new class extends Migration
{
    public function up()
    {
        Schema::create('trainer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->string('phone', 30)->nullable();
            $table->string('specialties', 255)->nullable();
            $table->text('bio')->nullable();
            $table->date('started_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down()
    {
        Schema::dropIfExists('trainer_profiles');
    }
};
