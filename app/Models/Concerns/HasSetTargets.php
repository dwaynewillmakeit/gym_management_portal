<?php

namespace App\Models\Concerns;

use App\Support\Duration;

/**
 * Shared by routine and plan exercises: an `exercise` relation and ordered
 * `sets` with target_reps / target_weight / target_duration_seconds /
 * target_distance_m (C43, R34).
 */
trait HasSetTargets
{
    /** E.g. "3 sets: 12 / 10 / 8 reps · 95 / 105 / 115 lb". Only measures the exercise tracks. */
    public function targetSummary(): string
    {
        return static::summarizeTargets($this->exercise, $this->sets);
    }

    /**
     * The same summary for any list of target rows (models or arrays with target_* keys),
     * e.g. the targets copied into the workout log editor.
     */
    public static function summarizeTargets(?\App\Models\Exercise $exercise, \Illuminate\Support\Collection $sets): string
    {
        $count = $sets->count();
        $parts = [];

        $measures = [
            'tracks_reps' => ['target_reps', fn ($v) => (string) $v, ' reps'],
            'tracks_weight' => ['target_weight', fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'), ' lb'],
            'tracks_duration' => ['target_duration_seconds', fn ($v) => Duration::format((int) $v), ''],
            'tracks_distance' => ['target_distance_m', fn ($v) => number_format((int) $v), ' m'],
        ];

        foreach ($measures as $flag => [$column, $format, $unit]) {
            if (! $exercise?->{$flag}) {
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

    /** Set rows as plain target arrays, for copying. */
    public function setTargets(): array
    {
        return $this->sets->map(fn ($set) => [
            'target_reps' => $set->target_reps,
            'target_weight' => $set->target_weight,
            'target_duration_seconds' => $set->target_duration_seconds,
            'target_distance_m' => $set->target_distance_m,
        ])->values()->all();
    }
}
