<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One workout in a training plan (C48), usually copied from a routine (C47). */
class TrainingPlanWorkout extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public function plan(): BelongsTo
    {
        return $this->belongsTo(TrainingPlan::class, 'training_plan_id');
    }

    public function sourceRoutine(): BelongsTo
    {
        return $this->belongsTo(Routine::class, 'source_routine_id');
    }

    /** Ordered exercises (soft-deleted ones excluded). */
    public function exercises(): HasMany
    {
        return $this->hasMany(TrainingPlanExercise::class)->orderBy('position')->orderBy('id');
    }
}
