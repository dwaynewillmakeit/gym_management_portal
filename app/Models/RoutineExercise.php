<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasSetTargets;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One exercise in a routine, with its per-set targets (C43, C44). */
class RoutineExercise extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns, HasSetTargets;

    public const MAX_SETS = 20;
    public const NOTES_MAX = 500;
    public const REST_MAX = 3600;

    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(RoutineExerciseSet::class)->orderBy('set_number');
    }
}
