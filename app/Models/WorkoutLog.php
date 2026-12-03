<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * What one client actually did in a workout (MVP 10, C54–C56, R42–R44).
 * Optionally started from a plan workout or a scheduled session. Soft-deleted.
 */
class WorkoutLog extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public const NAME_MAX = 100;
    public const NOTES_MAX = 2000;
    public const MAX_EXERCISES = 50;

    protected function casts(): array
    {
        return [
            'performed_on' => DateOnly::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(TrainingPlan::class, 'training_plan_id')->withTrashed();
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(TrainingPlanWorkout::class, 'training_plan_workout_id')->withTrashed();
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutLogExercise::class)->orderBy('position')->orderBy('id');
    }
}
