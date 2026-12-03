<?php

namespace App\Models;

use App\Support\Duration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One exercise in a workout log. Replaced when the log is saved (R44). */
class WorkoutLogExercise extends Model
{
    public const MAX_SETS = 20;
    public const NOTES_MAX = 500;

    /** Measure flag => [actual column, target column, label]. */
    public const COLUMNS = [
        'tracks_reps' => ['reps', 'target_reps', 'Reps'],
        'tracks_weight' => ['weight', 'target_weight', 'Weight (lb)'],
        'tracks_duration' => ['duration_seconds', 'target_duration_seconds', 'Duration'],
        'tracks_distance' => ['distance_m', 'target_distance_m', 'Distance (m)'],
    ];

    public function log(): BelongsTo
    {
        return $this->belongsTo(WorkoutLog::class, 'workout_log_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutLogSet::class)->orderBy('set_number');
    }

    /** Display value for a set column, e.g. "12", "95", "1:30", "400". */
    public static function display(string $column, $value): string
    {
        if ($value === null) {
            return '–';
        }

        return match ($column) {
            'weight', 'target_weight' => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.'),
            'duration_seconds', 'target_duration_seconds' => Duration::format((int) $value),
            'distance_m', 'target_distance_m' => number_format((int) $value),
            default => (string) $value,
        };
    }
}
