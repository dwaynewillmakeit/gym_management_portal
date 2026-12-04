<?php

namespace App\Support\WorkoutLogs;

use App\Livewire\Forms\RoutineExerciseForm;
use App\Models\Exercise;
use App\Support\Duration;

/**
 * Set input rules and conversions shared by the individual and group workout
 * log editors (R43). Inputs are strings keyed reps / weight / duration /
 * distance; stored values use the workout_log_sets columns.
 */
class SetEntries
{
    public const BLANK_SET = ['reps' => '', 'weight' => '', 'duration' => '', 'distance' => ''];

    /** Measure flag => input key. */
    public const INPUTS = [
        'tracks_reps' => 'reps',
        'tracks_weight' => 'weight',
        'tracks_duration' => 'duration',
        'tracks_distance' => 'distance',
    ];

    /** Rules for one exercise entry (notes + sets) at $base, e.g. "entries.0". */
    public static function rules(string $base, int $maxSets, int $notesMax): array
    {
        return [
            "$base.notes" => ['nullable', 'string', 'max:' . $notesMax],
            "$base.sets" => ['required', 'array', 'min:1', 'max:' . $maxSets],
            "$base.sets.*.reps" => ['nullable', 'integer', 'min:0', 'max:1000'],
            "$base.sets.*.weight" => ['nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,2'],
            "$base.sets.*.duration" => ['nullable', 'string', function ($attribute, $value, $fail) {
                $seconds = Duration::parse($value);
                if ($seconds === null) {
                    $fail('Use seconds, m:ss or h:mm:ss.');
                } elseif ($seconds < 1 || $seconds > RoutineExerciseForm::DURATION_MAX) {
                    $fail('Between 1 second and 6 hours.');
                }
            }],
            "$base.sets.*.distance" => ['nullable', 'integer', 'min:1', 'max:100000'],
            "$base.sets.*.done" => ['nullable', 'boolean'],
        ];
    }

    /** Messages for entries matching $pattern, e.g. "entries.*" or "entries.*.*". */
    public static function messages(string $pattern, int $maxSets): array
    {
        return [
            "$pattern.sets.*.reps.*" => 'Whole number, 0–1000.',
            "$pattern.sets.*.weight.*" => '0–2000 lb, up to 2 decimals.',
            "$pattern.sets.*.distance.*" => 'Whole metres, 1–100,000.',
            "$pattern.sets.max" => 'At most ' . $maxSets . ' sets.',
        ];
    }

    /** "$base.sets.$j" errors for sets with no value in a measure the exercise tracks. */
    public static function emptySetErrors(?Exercise $exercise, array $sets, string $base): array
    {
        $errors = [];
        foreach (array_values($sets) as $j => $set) {
            $filled = collect(self::INPUTS)->contains(fn ($input, $flag) => $exercise?->{$flag} && trim((string) ($set[$input] ?? '')) !== '');
            if (! $filled) {
                $errors["$base.sets.$j"] = ['Enter a value or remove the set.'];
            }
        }

        return $errors;
    }

    /** Set rows to store: actual values for tracked measures plus the copied targets. */
    public static function values(Exercise $exercise, array $sets, array $targets): array
    {
        $out = [];
        foreach (array_values($sets) as $j => $set) {
            $target = $targets[$j] ?? [];
            $out[] = [
                'reps' => $exercise->tracks_reps ? self::intOrNull($set['reps'] ?? null) : null,
                'weight' => $exercise->tracks_weight && trim((string) ($set['weight'] ?? '')) !== ''
                    ? number_format((float) $set['weight'], 2, '.', '') : null,
                'duration_seconds' => $exercise->tracks_duration ? Duration::parse($set['duration'] ?? null) : null,
                'distance_m' => $exercise->tracks_distance ? self::intOrNull($set['distance'] ?? null) : null,
                // The Done tick (C93) exists only where the editor sends it; otherwise not recorded.
                'is_completed' => isset($set['done']) ? (bool) $set['done'] : null,
                'target_reps' => $target['target_reps'] ?? null,
                'target_weight' => $target['target_weight'] ?? null,
                'target_duration_seconds' => $target['target_duration_seconds'] ?? null,
                'target_distance_m' => $target['target_distance_m'] ?? null,
            ];
        }

        return $out;
    }

    /** Stored values (with an optional column prefix such as "target_") as input strings. */
    public static function inputs(array $values, string $prefix): array
    {
        $reps = $values[$prefix . 'reps'] ?? null;
        $weight = $values[$prefix . 'weight'] ?? null;
        $distance = $values[$prefix . 'distance_m'] ?? null;

        return [
            'reps' => $reps === null ? '' : (string) $reps,
            'weight' => $weight === null ? '' : rtrim(rtrim((string) $weight, '0'), '.'),
            'duration' => Duration::forInput($values[$prefix . 'duration_seconds'] ?? null),
            'distance' => $distance === null ? '' : (string) $distance,
        ];
    }

    /** Pre-filled inputs from plan targets, or one blank set. */
    public static function fromTargets(array $targets): array
    {
        return array_map(fn ($t) => self::inputs($t, 'target_'), $targets) ?: [self::BLANK_SET];
    }

    private static function intOrNull($value): ?int
    {
        return ($value === null || trim((string) $value) === '') ? null : (int) $value;
    }
}
