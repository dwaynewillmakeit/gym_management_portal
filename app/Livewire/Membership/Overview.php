<?php

namespace App\Livewire\Membership;

use App\Enums\ClientMembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Support\Money;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/**
 * Lightweight membership metrics. Definitions (all on the gym's business date):
 *
 * - Client counts use the client-level status (MembershipStatusResolver), so a
 *   client with several memberships is counted once:
 *     Active      = clients with a current membership (includes "expiring soon").
 *     Expiring    = clients whose current membership is in its warning window and
 *                   who have no follow-on membership booked.
 *     Upcoming    = clients whose next membership hasn't started and none is current.
 *     Expired     = clients whose memberships have all ended (cancelled ones ignored).
 * - Purchases / renewals this month = membership records sold (created) in the
 *   current calendar month, excluding cancelled ones and legacy imports.
 * - Membership income this month (needs "view payment records") = payments linked
 *   to those non-legacy memberships with a payment date in the current month,
 *   minus refunds on them dated in the current month (C67).
 */
class Overview extends Component
{
  use AuthorizesRequests;

  public function mount(): void
  {
    $this->authorize('viewAny', Membership::class);
  }

  public function render()
  {
    $today = BusinessDate::today();
    [$monthStartUtc, $monthEndUtc] = $this->businessMonthInUtc($today);

    $count = fn (ClientMembershipStatus $s) => Client::withMembershipStatus($s, $today)->count();

    $metrics = [
      'active' => $count(ClientMembershipStatus::Active) + $count(ClientMembershipStatus::ExpiringSoon),
      'expiring' => $count(ClientMembershipStatus::ExpiringSoon),
      'upcoming' => $count(ClientMembershipStatus::Upcoming),
      'expired' => $count(ClientMembershipStatus::Expired),
      'purchases' => $this->soldThisMonth(Membership::SOURCE_PURCHASE, $monthStartUtc, $monthEndUtc),
      'renewals' => $this->soldThisMonth(Membership::SOURCE_RENEWAL, $monthStartUtc, $monthEndUtc),
    ];

    $canSeeMoney = auth()->user()->can('viewAny', PaymentRecord::class);
    $income = null;
    $incomeCompact = null;
    if ($canSeeMoney) {
      $month = [$today->startOfMonth()->format('Y-m-d'), $today->endOfMonth()->format('Y-m-d')];
      $nonLegacy = fn ($m) => $m->where('source', '!=', Membership::SOURCE_LEGACY);
      // Refunds paid out this month reduce it (C67).
      $incomeCents = Money::sumToCents(PaymentRecord::query()->whereHas('membership', $nonLegacy)->whereBetween('date_paid', $month)->sum('amount'))
        - Money::sumToCents(MembershipRefund::query()->whereHas('membership', $nonLegacy)->whereBetween('refunded_on', $month)->sum('amount'));
      $income = Money::formatSignedCents($incomeCents);
      $incomeCompact = Money::formatCompactCents($incomeCents); // phones only, display (C100)
    }

    return view('livewire.membership.overview', [
      'today' => $today,
      'metrics' => $metrics,
      'income' => $income,
      'incomeCompact' => $incomeCompact,
      'expiringSoon' => Membership::with('client:id,name,telephone')->expiringSoonOn($today)
        ->orderBy('end_date')->limit(10)->get(),
      'recentPurchases' => $this->recent(Membership::SOURCE_PURCHASE),
      'recentRenewals' => $this->recent(Membership::SOURCE_RENEWAL),
      'byPlan' => Membership::activeOn($today)
        ->selectRaw('plan_name, count(*) as total')
        ->groupBy('plan_name')->orderByDesc('total')->get(),
      'canPurchase' => auth()->user()->can('purchase', Membership::class),
      'canViewPlans' => auth()->user()->can('viewAny', \App\Models\MembershipPlan::class),
    ])->extends('layouts.app');
  }

  private function soldThisMonth(string $source, CarbonImmutable $from, CarbonImmutable $to): int
  {
    return Membership::where('source', $source)->notCancelled()
      ->where('created_at', '>=', $from)->where('created_at', '<', $to)->count();
  }

  private function recent(string $source)
  {
    return Membership::with('client:id,name')->where('source', $source)->latest()->limit(5)->get();
  }

  /** [start, end) of the gym's current calendar month, as UTC timestamps. */
  private function businessMonthInUtc(CarbonImmutable $today): array
  {
    $tz = config('gym.timezone');
    $start = CarbonImmutable::parse($today->startOfMonth()->format('Y-m-d'), $tz)->utc();
    $end = CarbonImmutable::parse($today->startOfMonth()->addMonthNoOverflow()->format('Y-m-d'), $tz)->utc();

    return [$start, $end];
  }
}
