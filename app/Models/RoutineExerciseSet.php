<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Targets for one set of a routine exercise (C43). Weight in lb, duration in
 * seconds, distance in metres (R34). Rows are replaced when the sets are saved.
 */
class RoutineExerciseSet extends Model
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

    public function routineExercise(): BelongsTo
    {
        return $this->belongsTo(RoutineExercise::class);
    }
}
