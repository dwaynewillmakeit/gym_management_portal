<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use App\Support\Duration;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One exercise in a routine, with its per-set targets (C43, C44). */
class RoutineExercise extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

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

    /** E.g. "3 sets: 12 / 10 / 8 reps · 95 / 105 / 115 lb". Only measures the exercise tracks. */
    public function targetSummary(): string
    {
        $sets = $this->sets;
        $count = $sets->count();
        $parts = [];

        $measures = [
            'tracks_reps' => ['target_reps', fn ($v) => (string) $v, ' reps'],
            'tracks_weight' => ['target_weight', fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'), ' lb'],
            'tracks_duration' => ['target_duration_seconds', fn ($v) => Duration::format((int) $v), ''],
            'tracks_distance' => ['target_distance_m', fn ($v) => number_format((int) $v), ' m'],
        ];

        foreach ($measures as $flag => [$column, $format, $unit]) {
            if (! $this->exercise?->{$flag}) {
                continue;
            }
            $values = $sets->pluck($column);
            if ($values->filter(fn ($v) => $v !== null)->isEmpty()) {
                continue;
            }
            $shown = $values->map(fn ($v) => $v === null ? '–' : $format($v));
            $parts[] = ($shown->unique()->count() === 1 ? $shown->first() : $shown->implode(' / ')) . $unit;
        }

        $label = $count . ' ' . ($count === 1 ? 'set' : 'sets');

        return $parts ? $label . ': ' . implode(' · ', $parts) : $label;
    }
}
