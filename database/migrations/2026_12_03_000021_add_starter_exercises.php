<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Starter exercises for the catalogue (C88). Inserted here because deploys only
 * run the permission seeder. Safe to re-run: an exercise whose name already
 * exists is skipped, so staff-made exercises are never changed. Categories,
 * muscle groups and equipment are matched by name to the starter list entries
 * from the MVP 06 migration; a missing muscle group or equipment is left empty,
 * and an exercise whose category is missing is skipped.
 */
return new class extends Migration
{
    // name => [category, muscle group, equipment|null, measures (R reps, W weight, D duration, X distance), instructions]
    private const EXERCISES = [
        // Strength: legs and glutes
        'Barbell Back Squat' => ['Strength', 'Legs', 'Barbell', 'RW', 'Bar on upper back, feet shoulder-width; sit hips back and down until thighs are parallel, then drive up.'],
        'Goblet Squat' => ['Strength', 'Legs', 'Kettlebell', 'RW', 'Hold the weight at the chest, elbows in; squat between the knees keeping the chest up.'],
        'Bodyweight Squat' => ['Strength', 'Legs', 'None (bodyweight)', 'R', 'Feet shoulder-width, arms forward; squat to parallel with heels down.'],
        'Walking Lunge' => ['Strength', 'Legs', 'Dumbbells', 'RW', 'Step forward and lower the back knee towards the floor; push through the front heel into the next step.'],
        'Bulgarian Split Squat' => ['Strength', 'Legs', 'Dumbbells', 'RW', 'Rear foot on a bench; lower straight down on the front leg, knee tracking over the toes.'],
        'Leg Press' => ['Strength', 'Legs', 'Weight machine', 'RW', 'Feet mid-platform; lower until knees reach about 90 degrees without the lower back lifting.'],
        'Lying Leg Curl' => ['Strength', 'Legs', 'Weight machine', 'RW', 'Pad just above the heels; curl towards the glutes and lower slowly.'],
        'Standing Calf Raise' => ['Strength', 'Legs', 'Weight machine', 'RW', 'Rise onto the balls of the feet, pause at the top, lower the heels below the step.'],
        'Romanian Deadlift' => ['Strength', 'Legs', 'Barbell', 'RW', 'Soft knees, hinge at the hips with a flat back, bar close to the legs; stand by squeezing the glutes.'],
        'Conventional Deadlift' => ['Strength', 'Back', 'Barbell', 'RW', 'Bar over mid-foot, flat back, brace; push the floor away and lock out hips and knees together.'],
        'Hip Thrust' => ['Strength', 'Glutes', 'Barbell', 'RW', 'Upper back on a bench, bar over the hips; drive hips up to a straight line, chin tucked.'],
        'Glute Bridge' => ['Strength', 'Glutes', 'None (bodyweight)', 'R', 'Lying on the back, knees bent; lift the hips by squeezing the glutes, pause, lower.'],

        // Strength: chest
        'Barbell Bench Press' => ['Strength', 'Chest', 'Barbell', 'RW', 'Shoulder blades back, feet planted; lower the bar to mid-chest and press up.'],
        'Incline Dumbbell Press' => ['Strength', 'Chest', 'Dumbbells', 'RW', 'Bench at 30-45 degrees; lower the dumbbells beside the upper chest and press together.'],
        'Push-up' => ['Strength', 'Chest', 'None (bodyweight)', 'R', 'Hands under the shoulders, body straight; lower the chest to the floor and push up.'],
        'Dumbbell Chest Fly' => ['Strength', 'Chest', 'Dumbbells', 'RW', 'Slight bend in the elbows; open the arms wide until a stretch in the chest, then bring together.'],

        // Strength: back
        'Pull-up' => ['Strength', 'Back', 'Pull-up bar', 'R', 'Overhand grip just wider than the shoulders; pull the chin over the bar, lower under control.'],
        'Lat Pulldown' => ['Strength', 'Back', 'Cable machine', 'RW', 'Wide grip; pull the bar to the upper chest leading with the elbows, return slowly.'],
        'Seated Cable Row' => ['Strength', 'Back', 'Cable machine', 'RW', 'Tall posture; pull the handle to the stomach squeezing the shoulder blades, extend slowly.'],
        'Bent-over Barbell Row' => ['Strength', 'Back', 'Barbell', 'RW', 'Hinge to about 45 degrees, flat back; row the bar to the lower ribs.'],
        'One-arm Dumbbell Row' => ['Strength', 'Back', 'Dumbbells', 'RW', 'Hand and knee on a bench; row the dumbbell to the hip keeping the back flat.'],
        'Inverted Row' => ['Strength', 'Back', 'Suspension trainer', 'R', 'Body straight under the handles; pull the chest up to the hands, lower slowly.'],

        // Strength: shoulders and arms
        'Overhead Press' => ['Strength', 'Shoulders', 'Barbell', 'RW', 'Bar at the collarbone, glutes tight; press straight overhead and lower to the start.'],
        'Seated Dumbbell Shoulder Press' => ['Strength', 'Shoulders', 'Dumbbells', 'RW', 'Back supported; press the dumbbells from shoulder height to overhead.'],
        'Lateral Raise' => ['Strength', 'Shoulders', 'Dumbbells', 'RW', 'Slight bend in the elbows; raise the arms to shoulder height, lower slowly.'],
        'Face Pull' => ['Strength', 'Shoulders', 'Cable machine', 'RW', 'Rope at face height; pull towards the forehead with elbows high, squeeze the rear shoulders.'],
        'Resistance Band Pull-apart' => ['Strength', 'Shoulders', 'Resistance band', 'R', 'Arms straight at shoulder height; pull the band apart to the chest, return slowly.'],
        'Dumbbell Biceps Curl' => ['Strength', 'Arms', 'Dumbbells', 'RW', 'Elbows at the sides; curl the dumbbells up and lower without swinging.'],
        'Hammer Curl' => ['Strength', 'Arms', 'Dumbbells', 'RW', 'Palms facing each other; curl up keeping the elbows still.'],
        'Triceps Rope Pushdown' => ['Strength', 'Arms', 'Cable machine', 'RW', 'Elbows pinned at the sides; push the rope down and spread it at the bottom.'],
        'Overhead Triceps Extension' => ['Strength', 'Arms', 'Dumbbells', 'RW', 'Dumbbell held overhead in both hands; lower behind the head and extend the elbows.'],
        'Bench Dip' => ['Strength', 'Arms', 'Bench', 'R', 'Hands on the bench edge; lower the body by bending the elbows to about 90 degrees, press up.'],

        // Core
        'Plank' => ['Core', 'Core', 'Exercise mat', 'D', 'Forearms under the shoulders, body straight from head to heels; hold without the hips sagging.'],
        'Side Plank' => ['Core', 'Core', 'Exercise mat', 'D', 'On one forearm, feet stacked; lift the hips into a straight line and hold. Repeat on the other side.'],
        'Crunch' => ['Core', 'Core', 'Exercise mat', 'R', 'Knees bent, hands by the ears; curl the shoulders off the floor and lower slowly.'],
        'Dead Bug' => ['Core', 'Core', 'Exercise mat', 'R', 'On the back, arms up, knees at 90 degrees; lower the opposite arm and leg, keeping the lower back down.'],
        'Russian Twist' => ['Core', 'Core', 'Medicine ball', 'RW', 'Seated, leaning back with feet up or down; rotate the ball from side to side.'],
        'Hanging Knee Raise' => ['Core', 'Core', 'Pull-up bar', 'R', 'Hang from the bar; raise the knees towards the chest without swinging, lower slowly.'],
        'Mountain Climber' => ['Core', 'Core', 'None (bodyweight)', 'D', 'High plank; drive the knees towards the chest one after the other at a steady pace.'],

        // Cardio
        'Treadmill Run' => ['Cardio', 'Legs', 'Treadmill', 'DX', 'Warm up at a walk, then run at the planned pace or incline.'],
        'Stationary Bike' => ['Cardio', 'Legs', 'Stationary bike', 'DX', 'Seat at hip height; ride at the planned resistance and cadence.'],
        'Rowing Machine' => ['Cardio', 'Full body', 'Rowing machine', 'DX', 'Push with the legs, then lean back and pull the handle to the ribs; return in reverse order.'],
        'Jump Rope' => ['Cardio', 'Full body', 'Jump rope', 'D', 'Small jumps on the balls of the feet, turning the rope from the wrists.'],
        'Jumping Jacks' => ['Cardio', 'Full body', 'None (bodyweight)', 'R', 'Jump the feet wide while raising the arms overhead, then back together.'],

        // Plyometrics
        'Box Jump' => ['Plyometrics', 'Legs', null, 'R', 'Swing the arms and jump onto the box, landing softly with knees bent; step down.'],
        'Burpee' => ['Plyometrics', 'Full body', 'None (bodyweight)', 'R', 'Squat, kick the feet back to a plank, return the feet and jump up.'],
        'Squat Jump' => ['Plyometrics', 'Legs', 'None (bodyweight)', 'R', 'Squat to parallel and jump explosively; land softly into the next squat.'],

        // Functional
        'Kettlebell Swing' => ['Functional', 'Glutes', 'Kettlebell', 'RW', 'Hinge and hike the bell back, then snap the hips forward to swing it to chest height.'],
        "Farmer's Carry" => ['Functional', 'Full body', 'Dumbbells', 'WX', 'Heavy weight in each hand, shoulders back; walk tall for the planned distance.'],
        'Medicine Ball Slam' => ['Functional', 'Full body', 'Medicine ball', 'RW', 'Raise the ball overhead and slam it to the floor using the whole body; catch and repeat.'],

        // Flexibility
        'Hamstring Stretch' => ['Flexibility', 'Legs', 'Exercise mat', 'D', 'Seated with one leg straight; reach towards the toes with a flat back and hold.'],
        'Hip Flexor Stretch' => ['Flexibility', 'Legs', 'Exercise mat', 'D', 'Half-kneeling; tuck the pelvis and shift forward until a stretch at the front of the hip. Hold each side.'],
        'Cat-Cow Stretch' => ['Flexibility', 'Back', 'Exercise mat', 'R', 'On hands and knees; alternate arching and rounding the back slowly with the breath.'],
    ];

    private const MEASURES = [
        'R' => 'tracks_reps',
        'W' => 'tracks_weight',
        'D' => 'tracks_duration',
        'X' => 'tracks_distance',
    ];

    public function up()
    {
        $lists = DB::table('exercise_list_items')->get(['id', 'type', 'name'])
            ->groupBy('type')
            ->map(fn ($items) => $items->pluck('id', 'name'));

        $existing = DB::table('exercises')->pluck('name')->map(fn ($name) => mb_strtolower($name))->flip();
        $now = now();

        foreach (self::EXERCISES as $name => [$category, $muscleGroup, $equipment, $measures, $instructions]) {
            $categoryId = $lists['category'][$category] ?? null;
            if ($categoryId === null || isset($existing[mb_strtolower($name)])) {
                continue;
            }

            $row = [
                'name' => $name,
                'category_id' => $categoryId,
                'muscle_group_id' => $lists['muscle_group'][$muscleGroup] ?? null,
                'equipment_id' => $equipment === null ? null : ($lists['equipment'][$equipment] ?? null),
                'instructions' => $instructions,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            foreach (self::MEASURES as $letter => $column) {
                $row[$column] = str_contains($measures, $letter);
            }

            DB::table('exercises')->insertOrIgnore($row);
        }
    }

    public function down()
    {
        // Left in place: staff may have edited these exercises or used them in routines and logs.
    }
};
