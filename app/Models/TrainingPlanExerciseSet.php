<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Targets for one set of a plan exercise (lb, seconds, metres; R34). Replaced when saved. */
class TrainingPlanExerciseSet extends Model
{
    protected function casts(): array
    {
        return [
            'set_number' => 'integer',
            'target_reps' => 'integer',
            'target_weight' => 'decimal:2',
            'target_duration_seconds' => 'integer',
            'target_distance_m' => 'integer',
        ];
    }
}
