<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Actual values for one set, with the plan's targets copied alongside (lb, seconds, metres; R34, R44). */
class WorkoutLogSet extends Model
{
    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'reps' => 'integer',
            'weight' => 'decimal:2',
            'duration_seconds' => 'integer',
            'distance_m' => 'integer',
            'is_completed' => 'boolean', // null = not recorded (R60)
            'target_reps' => 'integer',
            'target_weight' => 'decimal:2',
            'target_duration_seconds' => 'integer',
            'target_distance_m' => 'integer',
        ];
    }
}
