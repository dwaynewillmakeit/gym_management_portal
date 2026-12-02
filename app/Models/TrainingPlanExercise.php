<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasSetTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One exercise in a plan workout, with per-set targets (same rules as routines, R35). */
class TrainingPlanExercise extends Model
{
    use SoftDeletes, HasAuditColumns, HasSetTargets;

    public function workout(): BelongsTo
    {
        return $this->belongsTo(TrainingPlanWorkout::class, 'training_plan_workout_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(TrainingPlanExerciseSet::class)->orderBy('set_number');
    }
}
