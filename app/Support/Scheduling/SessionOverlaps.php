<?php

namespace App\Support\Scheduling;

use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Models\User;

/**
 * Finds scheduled sessions that overlap a proposed one (C51): same trainer,
 * same client (incl. their current groups' plans) or same group (incl. its
 * current members' individual plans). Overlaps are warnings, not errors.
 * Messages only name clients / groups the viewer can see.
 */
class SessionOverlaps
{
    /** @return list<string> one message per clashing session */
    public static function find(
        TrainingPlan $plan,
        int $trainerProfileId,
        string $date,
        string $start,
        string $end,
        User $viewer,
        ?int $ignoreSessionId = null,
    ): array {
        [$clientIds, $groupIds] = self::people($plan);

        $sessions = TrainingSession::query()
            ->notCancelled()
            ->overlapping($date, $start, $end)
            ->when($ignoreSessionId, fn ($q) => $q->whereKeyNot($ignoreSessionId))
            ->whereHas('plan')
            ->where(function ($q) use ($trainerProfileId, $clientIds, $groupIds) {
                $q->where('trainer_profile_id', $trainerProfileId)
                    ->orWhereHas('plan', fn ($p) => $p->whereIn('client_id', $clientIds ?: [0])
                        ->orWhereIn('training_group_id', $groupIds ?: [0]));
            })
            ->with(['plan.client:id,name', 'plan.group:id,name', 'trainer.user:id,name'])
            ->orderBy('start_time')
            ->get();

        return $sessions->map(function (TrainingSession $s) use ($trainerProfileId, $clientIds, $groupIds, $viewer) {
            $reasons = [];
            if ((int) $s->trainer_profile_id === $trainerProfileId) {
                $reasons[] = ($s->trainer?->user?->name ?? 'The trainer') . ' is already booked';
            }
            if (in_array((int) $s->plan->client_id, $clientIds, true) || in_array((int) $s->plan->training_group_id, $groupIds, true)) {
                $reasons[] = 'clashes with another session for ' . self::who($s, $viewer);
            }
            $what = $viewer->can('view', $s) ? ' (' . $s->plan->targetName() . ', ' . $s->plan->name . ')' : '';

            return $s->session_date->format('M d') . ' ' . $s->timeRange() . ': ' . implode('; ', $reasons) . $what;
        })->values()->all();
    }

    /**
     * Client ids and group ids whose sessions would clash with this plan's.
     * @return array{0: list<int>, 1: list<int>}
     */
    private static function people(TrainingPlan $plan): array
    {
        if ($plan->isGroupPlan()) {
            $members = $plan->group?->currentMembers()->pluck('client_id')->map(fn ($id) => (int) $id)->all() ?? [];

            return [$members, [(int) $plan->training_group_id]];
        }

        $groups = $plan->client?->groupMemberships()->current()->pluck('training_group_id')->map(fn ($id) => (int) $id)->all() ?? [];

        return [[(int) $plan->client_id], $groups];
    }

    private static function who(TrainingSession $s, User $viewer): string
    {
        $target = $s->plan->isGroupPlan() ? $s->plan->group : $s->plan->client;

        return $target && $viewer->can('view', $target) ? $target->name : 'a client or group you can\'t see';
    }
}
