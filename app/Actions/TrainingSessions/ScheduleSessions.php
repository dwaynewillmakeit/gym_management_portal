<?php

namespace App\Actions\TrainingSessions;

use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates one session, or a weekly series (C52), for a plan. Dates after the
 * plan's end date are skipped. Validation and the overlap warning (C51) are
 * done by the caller; this only writes, atomically.
 */
class ScheduleSessions
{
    /** Dates for $weeks weekly occurrences starting $first, within the plan. @return list<CarbonImmutable> */
    public static function dates(TrainingPlan $plan, CarbonImmutable $first, int $weeks): array
    {
        $dates = [];
        for ($i = 0; $i < $weeks; $i++) {
            $date = $first->addWeeks($i);
            if ($plan->ends_on && $date->gt($plan->ends_on)) {
                break;
            }
            $dates[] = $date;
        }

        return $dates;
    }

    /**
     * @param list<CarbonImmutable> $dates
     * @param array{training_plan_workout_id:?int, trainer_profile_id:int, start_time:string, end_time:string, duration_minutes:int, notes:?string} $values
     * @return int sessions created
     */
    public function handle(TrainingPlan $plan, array $dates, array $values): int
    {
        return DB::transaction(function () use ($plan, $dates, $values) {
            $seriesId = count($dates) > 1 ? (string) Str::uuid() : null;

            foreach ($dates as $date) {
                $session = new TrainingSession();
                $session->forceFill($values + [
                    'training_plan_id' => $plan->id,
                    'session_date' => $date,
                    'series_id' => $seriesId,
                ])->save();
            }

            return count($dates);
        });
    }
}
