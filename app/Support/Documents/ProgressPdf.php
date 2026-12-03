<?php

namespace App\Support\Documents;

use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Support\Progress\AssessmentProgress;
use App\Support\Progress\ExerciseProgress;
use App\Support\Progress\Period;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * PDF progress report (MVP 14, C62): the progress page's figures as tables
 * (no charts). Sections follow the user's permissions, like the page.
 * Callers authorize first (ClientPolicy::viewProgress).
 */
final class ProgressPdf
{
    public static function filename(Client $client, string $range): string
    {
        $name = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($client->name)), '-') ?: 'client';

        return "progress-{$name}-" . Period::normalise($range) . '.pdf';
    }

    public static function make(Client $client, string $range, User $user): \Barryvdh\DomPDF\PDF
    {
        $range = Period::normalise($range);
        $start = Period::start($range);
        $data = [
            'client' => $client,
            'periodLabel' => Period::label($range),
            'start' => $start,
            'summary' => null,
            'exercises' => null,
        ];

        if ($user->can('viewAny', BodyAssessment::class)) {
            $assessments = AssessmentProgress::inPeriod($client, $start);
            $data['assessmentCount'] = $assessments->count();
            $data['summary'] = AssessmentProgress::summary($assessments);
        }

        if ($user->can('viewForClient', [WorkoutLog::class, $client])) {
            $data['workoutCount'] = ExerciseProgress::logs($client, $start)->count();
            $data['exercises'] = ExerciseProgress::choices($client, $start)->map(function ($choice) use ($client, $start) {
                $rows = ExerciseProgress::rows($client, $choice->exercise, $start);
                [$key, $label] = self::mainMeasure($choice->exercise);

                return [
                    'name' => $choice->exercise->name,
                    'workouts' => $choice->workouts,
                    'label' => $label,
                    'key' => $key,
                    'first' => $key ? ($rows[0][$key] ?? null) : null,
                    'latest' => $key ? (end($rows)[$key] ?? null) : null,
                    'best' => $key ? collect($rows)->pluck($key)->filter(fn ($v) => $v !== null)->max(fn ($v) => (float) $v) : null,
                    'targetsMet' => array_sum(array_column($rows, 'targets_met')),
                    'targetsSet' => array_sum(array_column($rows, 'targets_set')),
                ];
            })->all();
        }

        return Pdf::loadView('documents.progress', $data)->setPaper('a4', 'portrait')->setOption('isFontSubsettingEnabled', true);
    }

    /** The figure that best shows progress for the exercise: weight, else reps, duration, distance. */
    private static function mainMeasure($exercise): array
    {
        return match (true) {
            (bool) $exercise->tracks_weight => ['best_weight', 'Heaviest weight (lb)'],
            (bool) $exercise->tracks_reps => ['best_reps', 'Most reps'],
            (bool) $exercise->tracks_duration => ['best_duration', 'Longest duration'],
            (bool) $exercise->tracks_distance => ['best_distance', 'Longest distance (m)'],
            default => [null, ''],
        };
    }
}
