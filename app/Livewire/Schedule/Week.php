<?php

namespace App\Livewire\Schedule;

use App\Models\TrainerProfile;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Week schedule (C53, R39): Monday–Sunday table of the sessions the user may
 * see, with week navigation, a trainer filter and an option to include
 * cancelled sessions.
 */
class Week extends Component
{
  use AuthorizesRequests;

  /** Any date in the week (Y-m-d); '' means this week. */
  #[Url(as: 'week', except: '')]
  public string $week = '';

  #[Url(as: 'trainer', except: '')]
  public string $trainerFilter = '';

  #[Url(as: 'cancelled', except: false)]
  public bool $showCancelled = false;

  public function mount(): void
  {
    $this->authorize('viewAny', TrainingSession::class);
  }

  public function render()
  {
    $user = auth()->user();
    $monday = $this->monday();
    $sunday = $monday->addDays(6);

    $sessions = TrainingSession::query()
      ->visibleTo($user)
      ->whereBetween('session_date', [$monday->format('Y-m-d'), $sunday->format('Y-m-d')])
      ->when(! $this->showCancelled, fn ($q) => $q->notCancelled())
      ->when($this->trainerFilter !== '', fn ($q) => $q->where('trainer_profile_id', (int) $this->trainerFilter))
      ->with(['plan.client', 'plan.group', 'workout:id,name', 'trainer.user:id,name', 'log:id,training_session_id'])
      ->orderBy('start_time')
      ->get();

    $days = collect(range(0, 6))->map(fn ($i) => $monday->addDays($i));
    $today = BusinessDate::today();
    $thisWeek = $today->betweenIncluded($monday, $sunday);
    $byDay = $sessions->groupBy(fn ($s) => $s->session_date->format('Y-m-d'));

    // Phones also list the next day with sessions under the picked one (C108): day => next day.
    $nextDays = [];
    $next = null;
    foreach ($days->reverse() as $day) {
      $key = $day->format('Y-m-d');
      if ($next !== null) {
        $nextDays[$key] = $next;
      }
      $next = $byDay->has($key) ? $key : $next;
    }

    return view('livewire.schedule.week', [
      'days' => $days,
      'sessions' => $byDay,
      'nextDays' => $nextDays,
      'details' => $this->popupDetails($sessions),
      'monday' => $monday,
      'sunday' => $sunday,
      'today' => $today,
      // Phones show one day at a time (C97, C108): today in the current week, else Monday.
      'defaultDay' => ($thisWeek ? $today : $monday)->format('Y-m-d'),
      'trainers' => TrainerProfile::query()->with('user:id,name')->get()->sortBy('user.name'),
      'total' => $sessions->count(),
      'activeFilters' => (int) ($this->trainerFilter !== '') + (int) $this->showCancelled,
    ])->extends('layouts.app');
  }

  public function previousWeek(): void
  {
    $this->week = $this->monday()->subWeek()->format('Y-m-d');
  }

  public function nextWeek(): void
  {
    $this->week = $this->monday()->addWeek()->format('Y-m-d');
  }

  public function thisWeek(): void
  {
    $this->week = '';
  }

  /**
   * What the session popup shows (C97), keyed by session id. Links only for what the user may
   * open: the plan, the client / group, and logging (same rules as the plan page).
   */
  private function popupDetails($sessions): array
  {
    $user = auth()->user();
    $memo = [];
    $can = function (string $ability, $subject) use ($user, &$memo): bool {
      $key = $ability . ':' . get_class($subject) . ':' . $subject->getKey();

      return $memo[$key] ??= $user->can($ability, $subject);
    };
    $canLog = function (string $ability, $subject) use ($user, &$memo): bool {
      $key = $ability . ':' . get_class($subject) . ':' . $subject->getKey();

      return $memo[$key] ??= $user->can($ability, [WorkoutLog::class, $subject]);
    };

    $out = [];
    foreach ($sessions as $session) {
      $plan = $session->plan;
      $group = $plan->isGroupPlan();
      $target = $group ? $plan->group : $plan->client;

      $log = null;
      $logLabel = null;
      if (! $session->isCancelled() && $target) {
        if ($group && $session->isGroupLoggable() && $canLog('createForGroup', $target)) {
          $log = route('workout-logs.group-create', ['group' => $target->id, 'session' => $session->id]);
          $logLabel = $session->isCompleted() ? 'Log missed members' : 'Log group workout';
        } elseif (! $group && $session->isCompleted() && $session->log && $user->can('view', $session->log)) {
          $log = route('workout-logs.show', ['log' => $session->log->id]);
          $logLabel = 'View log';
        } elseif (! $group && $session->isLoggable() && $canLog('createForClient', $target)) {
          $log = route('workout-logs.create', ['client' => $target->id, 'session' => $session->id]);
          $logLabel = 'Log workout';
        }
      }

      $out[$session->id] = [
        'type' => $group ? 'Group' : '1-on-1',
        'title' => $plan->targetName(),
        'when' => $session->session_date->format('D, M d') . ' · ' . $session->timeRange(),
        'status' => $session->isCancelled() ? 'Cancelled' : ($session->isCompleted() ? 'Completed' : 'Scheduled'),
        'plan' => $plan->name,
        'workout' => $session->workout?->name ?? '—',
        'trainer' => $session->trainer?->user?->name ?? '—',
        'notes' => $session->isCancelled() ? ($session->cancel_reason ?: null) : ($session->notes ?: null),
        'planUrl' => $can('view', $plan) ? route('training-plans.show', ['plan' => $plan->id]) : null,
        'targetUrl' => $target && $can('view', $target)
          ? ($group ? route('training-groups.show', ['group' => $target->id]) : route('clients.show', ['client' => $target->id]))
          : null,
        'targetLabel' => $group ? 'View group' : 'View profile',
        'logUrl' => $log,
        'logLabel' => $logLabel,
      ];
    }

    return $out;
  }

  private function monday(): CarbonImmutable
  {
    $date = BusinessDate::isValid($this->week) ? BusinessDate::parse($this->week) : BusinessDate::today();

    return $date->startOfWeek(CarbonImmutable::MONDAY);
  }
}
