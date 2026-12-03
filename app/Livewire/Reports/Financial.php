<?php

namespace App\Livewire\Reports;

use App\Livewire\Reports\Concerns\WithReportPeriod;
use App\Support\Reports\Csv;
use App\Support\Reports\FinancialReport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/**
 * Financial report (C68): income, refunds, expenses and net by month, and
 * membership revenue by plan and payment method. Figures are view data only.
 */
class Financial extends Component
{
  use AuthorizesRequests, WithReportPeriod;

  public const ABILITY = 'view-financial-report';

  public function exportCsv()
  {
    $this->authorize(self::ABILITY);
    $period = $this->reportPeriod();
    $r = FinancialReport::build($period);
    $t = $r['totals'];

    $rows = [
      ['Financial report', $period->fromDate() . ' to ' . $period->toDate()],
      [],
      ['Month', 'Membership payments', 'Refunds', 'Other income', 'Total income', 'Expenses', 'Net'],
    ];
    foreach ($r['monthly'] as $m) {
      $rows[] = [$m['month']->format('Y-m'), Csv::amount($m['membershipGrossCents']), Csv::amount($m['refundCents']), Csv::amount($m['otherIncomeCents']),
        Csv::amount($m['incomeCents']), Csv::amount($m['expenseCents']), Csv::amount($m['netCents'])];
    }
    $rows[] = ['Total', Csv::amount($t['membershipGrossCents']), Csv::amount($t['refundCents']), Csv::amount($t['otherIncomeCents']),
      Csv::amount($t['incomeCents']), Csv::amount($t['expenseCents']), Csv::amount($t['netCents'])];
    foreach (['Membership revenue by plan' => $r['byPlan'], 'Membership revenue by payment method' => $r['byMethod']] as $title => $list) {
      $rows[] = [];
      $rows[] = [$title, 'Payments', 'Gross', 'Refunds', 'Net'];
      foreach ($list as $row) {
        $rows[] = [$row['name'], $row['payments'], Csv::amount($row['grossCents']), Csv::amount($row['refundCents']), Csv::amount($row['netCents'])];
      }
    }
    $rows[] = [];
    $rows[] = ['Income by category', 'Amount'];
    foreach ($t['income'] as $row) {
      $rows[] = [$row['name'], Csv::amount($row['cents'])];
    }
    $rows[] = [];
    $rows[] = ['Expenses by category', 'Amount'];
    foreach ($t['expenses'] as $row) {
      $rows[] = [$row['name'], Csv::amount($row['cents'])];
    }

    return Csv::download($this->csvName('financial', $period), $rows);
  }

  public function render()
  {
    $period = $this->reportPeriod();
    $report = FinancialReport::build($period);
    $dollars = fn (string $key) => array_map(fn ($m) => round($m[$key] / 100, 2), $report['monthly']);

    return view('livewire.reports.financial', [
      'report' => $report,
      'reportPeriod' => $period,
      'chart' => count($report['monthly']) > 1 ? $this->barChart(
        [['name' => 'Income', 'data' => $dollars('incomeCents')], ['name' => 'Expenses', 'data' => $dollars('expenseCents')]],
        array_map(fn ($m) => $m['month']->format('M Y'), $report['monthly']),
        false, 'JMD',
      ) : null,
    ])->extends('layouts.app');
  }
}
