<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Exercise catalogue (MVP 06): editable lists (category, muscle group,
 * equipment) with starter values, and exercises. Starter values are inserted
 * here because deploys only run the permission seeder. Nothing is deleted:
 * list entries and exercises are deactivated.
 */
return new class extends Migration
{
    private const STARTER = [
        'category' => ['Strength', 'Cardio', 'Flexibility', 'Core', 'Plyometrics', 'Functional'],
        'muscle_group' => ['Chest', 'Back', 'Legs', 'Glutes', 'Shoulders', 'Arms', 'Core', 'Full body'],
        'equipment' => [
            'None (bodyweight)', 'Dumbbells', 'Barbell', 'Kettlebell', 'Resistance band', 'Cable machine',
            'Weight machine', 'Bench', 'Treadmill', 'Stationary bike', 'Rowing machine', 'Medicine ball',
            'Jump rope', 'Pull-up bar', 'Suspension trainer', 'Exercise mat',
        ],
    ];

    public function up()
    {
        Schema::create('exercise_list_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // category | muscle_group | equipment
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['type', 'name']);
            $table->index(['type', 'is_active']);
        });

        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->foreignId('category_id')->constrained('exercise_list_items');
            $table->foreignId('muscle_group_id')->nullable()->constrained('exercise_list_items');
            $table->foreignId('equipment_id')->nullable()->constrained('exercise_list_items');
            $table->text('instructions')->nullable();
            $table->boolean('tracks_reps')->default(false);
            $table->boolean('tracks_weight')->default(false);
            $table->boolean('tracks_duration')->default(false);
            $table->boolean('tracks_distance')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index('is_active');
        });

        $now = now();
        foreach (self::STARTER as $type => $names) {
            foreach ($names as $name) {
                DB::table('exercise_list_items')->insertOrIgnore([
                    'type' => $type,
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('exercises');
        Schema::dropIfExists('exercise_list_items');
    }
};
