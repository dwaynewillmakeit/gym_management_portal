<?php

namespace App\Livewire;

use App\Enums\ClientMembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use App\Support\Finance\FinanceSummary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Operational dashboard (MVP 15, C76–C78, R55). Open to every logged-in staff
 * member; each card is built only when the user holds the permission behind it.
 * The component has no actions: all figures are view data, not public properties.
 */
class Dashboard extends Component
{
  /** Assigned clients listed on a trainer's dashboard before "View all". */
  public const ASSIGNED_PREVIEW = 6;

  public function render()
  {
    $user = auth()->user();
    $today = BusinessDate::today();

    // The first three the user may use are buttons; the rest sit under "More" (R61).
    $quickActions = collect([
      ['Add client', 'bx-user-plus', route('clients.create'), $user->can('create', Client::class)],
      ['Sell membership', 'bx-id-card', route('memberships.purchase'), $user->can('purchase', Membership::class)],
      ['Record expense', 'bx-receipt', route('finance.expenses'), $user->can('add expenses')],
      ['View clients', 'bx-group', route('clients.all'), $user->can('viewAny', Client::class)],
      ['Schedule', 'bx-calendar', route('schedule.week'), $user->can('viewAny', TrainingSession::class)],
      ['Record other income', 'bx-money', route('finance.income'), $user->can('add income')],
    ])->filter(fn ($action) => $action[3])->values();

    $cards = [
      'schedule' => $user->can('viewAny', TrainingSession::class) ? $this->schedule($today) : null,
      'memberships' => $user->can('viewAny', Membership::class) ? $this->memberships($today) : null,
      'money' => $user->can('view finance summary') ? $this->money($today) : null,
      'clients' => $this->clients(),
    ];

    return view('livewire.dashboard', [
      'today' => $today,
      'quickActions' => $quickActions,
      'cards' => $cards,
      'hasCards' => collect($cards)->filter()->isNotEmpty(),
    ]);
  }

  /** Today's sessions (R55): the user's own first; others only for users who see every client or group. */
  private function schedule(CarbonImmutable $today): array
  {
    $user = auth()->user();
    $sessions = TrainingSession::query()
      ->visibleTo($user)
      ->whereDate('session_date', $today->format('Y-m-d'))
      ->with(['plan.client:id,name,status', 'plan.group:id,name,is_active', 'workout:id,name', 'trainer.user:id,name', 'log:id,training_session_id'])
      ->orderBy('start_time')
      ->get();

    [$mine, $others] = $sessions->partition(fn ($s) => $s->trainer?->user_id === $user->id);
    $seesAll = $user->can('view clients') || $user->can('view training groups');
    $shown = $seesAll ? $sessions : $mine;

    // "Next up": the first shown session still scheduled that has not ended yet.
    $now = now()->setTimezone(config('gym.timezone'))->format('H:i');
    $next = $shown->first(fn ($s) => ! $s->isCancelled() && ! $s->isCompleted() && $s->end_time > $now);

    return [
      'mine' => $this->withLogActions($mine->values()),
      'others' => $seesAll ? $this->withLogActions($others->values()) : collect(),
      'hasProfile' => $user->trainerProfile()->exists(),
      'count' => $shown->reject(fn ($s) => $s->isCancelled())->count(),
      'nextId' => $next?->id,
    ];
  }

  /** Pairs each session with the log action the plan page would offer (label, url, primary?) or null. */
  private function withLogActions(Collection $sessions): Collection
  {
    $user = auth()->user();

    return $sessions->map(function (TrainingSession $session) use ($user) {
      $plan = $session->plan;
      $action = null;
      if ($plan?->isGroupPlan()) {
        if ($session->isGroupLoggable() && $plan->group && $user->can('createForGroup', [WorkoutLog::class, $plan->group])) {
          $action = [
            $session->isCompleted() ? 'Log missed members' : 'Log group workout',
            route('workout-logs.group-create', ['group' => $plan->training_group_id, 'session' => $session->id]),
            ! $session->isCompleted(),
          ];
        }
      } elseif ($plan?->client) {
        if ($session->isCompleted() && $session->log && $user->can('viewForClient', [WorkoutLog::class, $plan->client])) {
          $action = ['View log', route('workout-logs.show', ['log' => $session->log->id]), false];
        } elseif ($session->isLoggable() && $user->can('createForClient', [WorkoutLog::class, $plan->client])) {
          $action = ['Log workout', route('workout-logs.create', ['client' => $plan->client_id, 'session' => $session->id]), true];
        }
      }

      return ['session' => $session, 'action' => $action];
    });
  }

  /** Same client-status definitions as the Membership Overview. */
  private function memberships(CarbonImmutable $today): array
  {
    $count = fn (ClientMembershipStatus $s) => Client::withMembershipStatus($s, $today)->count();
    $expiring = $count(ClientMembershipStatus::ExpiringSoon);

    return [
      'active' => $count(ClientMembershipStatus::Active) + $expiring,
      'expiring' => $expiring,
      'expired' => $count(ClientMembershipStatus::Expired),
      'expiringSoon' => Membership::with('client:id,name')->expiringSoonOn($today)
        ->orderBy('end_date')->orderBy('id')->limit(5)->get(),
    ];
  }

  private function money(CarbonImmutable $today): array
  {
    $month = FinanceSummary::forPeriod($today->startOfMonth()->format('Y-m-d'), $today->endOfMonth()->format('Y-m-d'));
    $monthly = FinanceSummary::monthly($today, 6);

    return [
      'month' => $month,
      'chart' => [
        'chart' => ['type' => 'bar', 'height' => 220, 'toolbar' => ['show' => false], 'animations' => ['enabled' => false], 'fontFamily' => 'Public Sans, sans-serif'],
        'series' => [
          ['name' => 'Income', 'data' => array_map(fn ($r) => round($r['incomeCents'] / 100, 2), $monthly)],
          ['name' => 'Expenses', 'data' => array_map(fn ($r) => round($r['expenseCents'] / 100, 2), $monthly)],
        ],
        'xaxis' => ['categories' => array_map(fn ($r) => $r['month']->format('M'), $monthly)],
        'yaxis' => ['decimalsInFloat' => 0],
        'plotOptions' => ['bar' => ['columnWidth' => '55%', 'borderRadius' => 2]],
        'colors' => ['#696cff', '#ff3e1d'],
        'dataLabels' => ['enabled' => false],
      ],
    ];
  }

  /** Trainer counts plus recent logs of visible clients (R55); null when neither applies. */
  private function clients(): ?array
  {
    $user = auth()->user();
    $profile = $user->trainerProfile;
    $canLogs = $user->can('view workout logs') && $user->can('viewAny', Client::class);

    if (! $profile && ! $canLogs) {
      return null;
    }

    return [
      'counts' => $profile ? [
        'clients' => Client::withCurrentTrainer($profile->id)->count(),
        'groups' => TrainingGroup::ledBy($user)->count(),
      ] : null,
      // Trainer hub (Stitch part 4): the first assigned clients, each with a Log button when allowed.
      'assigned' => $profile
        ? Client::withCurrentTrainer($profile->id)->orderBy('name')->limit(self::ASSIGNED_PREVIEW)->get()
          ->map(fn (Client $client) => [
            'client' => $client,
            'canView' => $user->can('view', $client),
            'canLog' => $client->isActive() && $user->can('createForClient', [WorkoutLog::class, $client]),
          ])
        : null,
      'logs' => $canLogs
        ? WorkoutLog::query()
          ->when(! $user->can('viewAll', Client::class), fn ($q) => $q->whereHas('client', fn ($c) => $c->assignedTo($user)))
          ->with('client:id,name')->withCount('exercises')
          ->orderByDesc('performed_on')->orderByDesc('id')
          ->limit(5)->get()
        : null,
    ];
  }
}
