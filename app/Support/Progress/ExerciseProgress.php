<?php

namespace App\Support\Progress;

use App\Models\Client;
use App\Models\Exercise;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Workout performance per exercise (C63, R48): for each workout in a period,
 * the best set values, total volume and how many sets met their target.
 * Individual and group logs count alike (both are plain workout_logs rows).
 */
final class ExerciseProgress
{
    /** Logs of the client in the period (not deleted). */
    public static function logs(Client $client, ?CarbonImmutable $start)
    {
        return WorkoutLog::where('client_id', $client->id)
            ->when($start, fn ($q) => $q->where('performed_on', '>=', $start->format('Y-m-d')));
    }

    /** @return Collection<int, object{exercise: Exercise, workouts: int}> exercises logged in the period, most logged first */
    public static function choices(Client $client, ?CarbonImmutable $start): Collection
    {
        $counts = WorkoutLogExercise::whereIn('workout_log_id', self::logs($client, $start)->select('id'))
            ->selectRaw('exercise_id, count(distinct workout_log_id) as workouts')
            ->groupBy('exercise_id')
            ->pluck('workouts', 'exercise_id');
        $exercises = Exercise::whereKey($counts->keys())->get(['id', 'name', 'tracks_reps', 'tracks_weight', 'tracks_duration', 'tracks_distance']);

        return $exercises
            ->map(fn ($e) => (object) ['exercise' => $e, 'workouts' => (int) $counts[$e->id]])
            ->sortBy([['workouts', 'desc'], [fn ($a, $b) => strcmp($a->exercise->name, $b->exercise->name)]])
            ->values();
    }

    /**
     * One row per logged workout of the exercise, oldest first.
     *
     * @return list<array{log_id: int, date: CarbonImmutable, sets: int, best_weight: ?string, best_reps: ?int, volume: ?string, best_duration: ?int, best_distance: ?int, targets_met: int, targets_set: int}>
     */
    public static function rows(Client $client, Exercise $exercise, ?CarbonImmutable $start): array
    {
        $entries = WorkoutLogExercise::where('exercise_id', $exercise->id)
            ->whereIn('workout_log_id', self::logs($client, $start)->select('id'))
            ->with(['sets', 'log:id,performed_on'])
            ->get()
            ->sortBy([[fn ($a, $b) => $a->log->performed_on <=> $b->log->performed_on], ['workout_log_id', 'asc'], ['position', 'asc']]);

        // A log may list the same exercise twice; merge its sets into one row.
        $rows = [];
        foreach ($entries->groupBy('workout_log_id') as $logId => $group) {
            $sets = $group->flatMap->sets;
            $weights = $sets->pluck('weight')->filter(fn ($w) => $w !== null)->map(fn ($w) => AssessmentProgress::hundredths($w));
            $volume = $sets->filter(fn ($s) => $s->reps !== null && $s->weight !== null)
                ->sum(fn ($s) => $s->reps * AssessmentProgress::hundredths($s->weight));
            $withTargets = $sets->filter(fn ($s) => self::hasTarget($s));

            $rows[] = [
                'log_id' => (int) $logId,
                'date' => $group->first()->log->performed_on,
                'sets' => $sets->count(),
                'best_weight' => $weights->isEmpty() ? null : AssessmentProgress::fromHundredths($weights->max()),
                'best_reps' => $sets->pluck('reps')->filter(fn ($v) => $v !== null)->max(),
                'volume' => $exercise->tracks_reps && $exercise->tracks_weight && $volume > 0 ? AssessmentProgress::fromHundredths($volume) : null,
                'best_duration' => $sets->pluck('duration_seconds')->filter(fn ($v) => $v !== null)->max(),
                'best_distance' => $sets->pluck('distance_m')->filter(fn ($v) => $v !== null)->max(),
                'targets_met' => $withTargets->filter(fn ($s) => self::metTarget($s))->count(),
                'targets_set' => $withTargets->count(),
            ];
        }

        return $rows;
    }

    private static function hasTarget($set): bool
    {
        return $set->target_reps !== null || $set->target_weight !== null
            || $set->target_duration_seconds !== null || $set->target_distance_m !== null;
    }

    /** Every target the set has is reached; a missing actual misses the target. */
    public static function metTarget($set): bool
    {
        $pairs = [
            [$set->reps, $set->target_reps],
            [$set->weight === null ? null : AssessmentProgress::hundredths($set->weight), $set->target_weight === null ? null : AssessmentProgress::hundredths($set->target_weight)],
            [$set->duration_seconds, $set->target_duration_seconds],
            [$set->distance_m, $set->target_distance_m],
        ];
        foreach ($pairs as [$actual, $target]) {
            if ($target !== null && ($actual === null || $actual < $target)) {
                return false;
            }
        }

        return true;
    }
}
