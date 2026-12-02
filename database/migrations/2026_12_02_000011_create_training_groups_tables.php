<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training groups (MVP 05), their members and their trainers (decisions
 * C34–C37). Groups are deactivated, never deleted. Member and trainer rows
 * are current while left_on / ended_on is null, and are never deleted.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('training_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('training_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_group_id')->constrained('training_groups');
            $table->foreignId('client_id')->constrained('clients');
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->string('left_reason', 255)->nullable();
            $table->foreignId('left_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['training_group_id', 'left_on']);
            $table->index(['client_id', 'left_on']);
        });

        Schema::create('training_group_trainers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_group_id')->constrained('training_groups');
            $table->foreignId('trainer_profile_id')->constrained('trainer_profiles');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->string('end_reason', 255)->nullable();
            $table->foreignId('ended_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['training_group_id', 'ended_on']);
            $table->index(['trainer_profile_id', 'ended_on']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('training_group_trainers');
        Schema::dropIfExists('training_group_members');
        Schema::dropIfExists('training_groups');
    }
};
