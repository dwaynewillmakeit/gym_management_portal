<?php

namespace App\Support\Reports;

use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;

/**
 * Trainer activity for a period (R51). Per trainer profile: current client
 * assignments and group roles (today), sessions in the period by outcome
 * (completed, cancelled, and past sessions still scheduled, i.e. not logged),
 * and workout logs the trainer's user recorded with a date in the period.
 * Inactive trainers appear only when they have activity in the period.
 */
final class TrainingReport
{
    public static function build(ReportPeriod $period): array
    {
        $range = [$period->fromDate(), $period->toDate()];
        $today = BusinessDate::today()->format('Y-m-d');

        $sessions = TrainingSession::whereBetween('session_date', $range)
            ->selectRaw("trainer_profile_id,
                sum(case when status = ? then 1 else 0 end) as completed,
                sum(case when status = ? then 1 else 0 end) as cancelled,
                sum(case when status = ? and session_date < ? then 1 else 0 end) as missed,
                sum(case when status = ? and session_date >= ? then 1 else 0 end) as upcoming",
                [TrainingSession::STATUS_COMPLETED, TrainingSession::STATUS_CANCELLED,
                    TrainingSession::STATUS_SCHEDULED, $today, TrainingSession::STATUS_SCHEDULED, $today])
            ->groupBy('trainer_profile_id')->get()->keyBy('trainer_profile_id');

        $logs = WorkoutLog::whereBetween('performed_on', $range)->whereNotNull('created_by')
            ->selectRaw('created_by, count(*) as logs, count(distinct client_id) as clients')
            ->groupBy('created_by')->get()->keyBy('created_by');

        $clients = ClientTrainerAssignment::current()->selectRaw('trainer_profile_id, count(*) as total')
            ->groupBy('trainer_profile_id')->pluck('total', 'trainer_profile_id');
        $groups = TrainingGroupTrainer::current()
            ->whereHas('group', fn ($g) => $g->where('is_active', true))
            ->selectRaw('trainer_profile_id, count(*) as total')
            ->groupBy('trainer_profile_id')->pluck('total', 'trainer_profile_id');

        $rows = TrainerProfile::with('user:id,name,is_active')->get()
            ->map(function (TrainerProfile $t) use ($sessions, $logs, $clients, $groups) {
                $s = $sessions[$t->id] ?? null;
                $l = $logs[$t->user_id] ?? null;

                return [
                    'id' => $t->id,
                    'name' => $t->user?->name ?? 'Unknown',
                    'active' => $t->is_active && (bool) $t->user?->is_active,
                    'clients' => (int) ($clients[$t->id] ?? 0),
                    'groups' => (int) ($groups[$t->id] ?? 0),
                    'completed' => (int) ($s->completed ?? 0),
                    'cancelled' => (int) ($s->cancelled ?? 0),
                    'missed' => (int) ($s->missed ?? 0),
                    'upcoming' => (int) ($s->upcoming ?? 0),
                    'logs' => (int) ($l->logs ?? 0),
                    'clientsLogged' => (int) ($l->clients ?? 0),
                ];
            })
            ->filter(fn ($r) => $r['active'] || $r['completed'] + $r['cancelled'] + $r['missed'] + $r['upcoming'] + $r['logs'] > 0)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        $sum = fn ($key) => array_sum(array_column($rows, $key));

        return [
            'rows' => $rows,
            'totals' => [
                'completed' => $sum('completed'),
                'cancelled' => $sum('cancelled'),
                'missed' => $sum('missed'),
                'upcoming' => $sum('upcoming'),
                // All logs in the period, including ones recorded by staff without a trainer profile.
                'logs' => WorkoutLog::whereBetween('performed_on', $range)->count(),
                'clientsLogged' => WorkoutLog::whereBetween('performed_on', $range)->distinct()->count('client_id'),
            ],
        ];
    }
}
