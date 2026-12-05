<?php

namespace App\Livewire\Reports;

use App\Livewire\Reports\Concerns\WithReportPeriod;
use App\Support\Reports\Csv;
use App\Support\Reports\MembershipReport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/**
 * Membership report (C68, R51): status counts, sales, cancellations,
 * refunds, new clients and the renewal rate for a period. Refund amounts
 * show only to users who can see payments.
 */
class Memberships extends Component
{
  use AuthorizesRequests, WithReportPeriod;

  public const ABILITY = 'view-membership-report';

  public function exportCsv()
  {
    $this->authorize(self::ABILITY);
    $period = $this->reportPeriod();
    $r = MembershipReport::build($period);
    $money = $this->canSeeMoney();

    $rows = [
      ['Membership report', $period->fromDate() . ' to ' . $period->toDate()],
      [],
      ['Measure', 'Value'],
      ['Active clients on ' . $r['statusDay']->format('Y-m-d'), $r['status']['active']],
      ['Expiring soon', $r['status']['expiring']],
      ['Upcoming', $r['status']['upcoming']],
      ['Expired', $r['status']['expired']],
      ['New memberships sold', $r['purchases']],
      ['Renewals sold', $r['renewals']],
      ['Cancellations', $r['cancellations']],
      ['Refunds', $r['refunds']],
    ];
    if ($money) {
      $rows[] = ['Refunded amount', Csv::amount($r['refundCents'])];
    }
    $rows[] = ['New clients', $r['newClients']];
    $rows[] = ['Memberships ended', $r['renewal']['ended']];
    $rows[] = ["Renewed within {$r['graceDays']} days", $r['renewal']['renewed']];
    $rows[] = ['Renewal rate %', $r['renewal']['rate']];
    $rows[] = [];
    $rows[] = ['Month', 'New memberships', 'Renewals', 'Cancellations'];
    foreach ($r['monthly'] as $m) {
      $rows[] = [$m['month']->format('Y-m'), $m['purchases'], $m['renewals'], $m['cancellations']];
    }
    $rows[] = [];
    $rows[] = ['Plan', 'Sold in period', 'Active on ' . $r['statusDay']->format('Y-m-d')];
    foreach ($r['byPlan'] as $p) {
      $rows[] = [$p['name'], $p['sold'], $p['active']];
    }

    return Csv::download($this->csvName('membership', $period), $rows);
  }

  public function render()
  {
    $period = $this->reportPeriod();
    $report = MembershipReport::build($period);

    return view('livewire.reports.memberships', [
      'report' => $report,
      'reportPeriod' => $period,
      'canSeeMoney' => $this->canSeeMoney(),
      'chart' => count($report['monthly']) > 1 ? $this->barChart(
        [
          ['name' => 'New memberships', 'data' => array_column($report['monthly'], 'purchases')],
          ['name' => 'Renewals', 'data' => array_column($report['monthly'], 'renewals')],
          ['name' => 'Cancellations', 'data' => array_column($report['monthly'], 'cancellations')],
        ],
        array_map(fn ($m) => $m['month']->format('M Y'), $report['monthly']),
        false, 'Memberships',
      ) : null,
    ])->extends('layouts.app');
  }

  private function canSeeMoney(): bool
  {
    return auth()->user()->can('viewAny', \App\Models\PaymentRecord::class);
  }
}
