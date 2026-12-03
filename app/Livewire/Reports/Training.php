<?php

namespace App\Livewire\Reports;

use App\Livewire\Reports\Concerns\WithReportPeriod;
use App\Support\Reports\Csv;
use App\Support\Reports\TrainingReport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/**
 * Training report (C68, R51): per-trainer client load, session outcomes and
 * workout logs for a period. Counts only; no client names.
 */
class Training extends Component
{
  use AuthorizesRequests, WithReportPeriod;

  public const ABILITY = 'view-training-report';

  public function exportCsv()
  {
    $this->authorize(self::ABILITY);
    $period = $this->reportPeriod();
    $r = TrainingReport::build($period);

    $rows = [
      ['Training report', $period->fromDate() . ' to ' . $period->toDate()],
      [],
      ['Trainer', 'Status', 'Current clients', 'Current groups', 'Sessions completed', 'Sessions cancelled', 'Past sessions not logged', 'Sessions still to come', 'Workout logs recorded', 'Clients logged'],
    ];
    foreach ($r['rows'] as $t) {
      $rows[] = [$t['name'], $t['active'] ? 'Active' : 'Inactive', $t['clients'], $t['groups'], $t['completed'], $t['cancelled'], $t['missed'], $t['upcoming'], $t['logs'], $t['clientsLogged']];
    }
    $tt = $r['totals'];
    $rows[] = ['All staff', '', '', '', $tt['completed'], $tt['cancelled'], $tt['missed'], $tt['upcoming'], $tt['logs'], $tt['clientsLogged']];

    return Csv::download($this->csvName('training', $period), $rows);
  }

  public function render()
  {
    $period = $this->reportPeriod();
    $report = TrainingReport::build($period);
    $withSessions = array_values(array_filter($report['rows'], fn ($t) => $t['completed'] + $t['cancelled'] + $t['missed'] > 0));

    return view('livewire.reports.training', [
      'report' => $report,
      'reportPeriod' => $period,
      'chart' => $withSessions ? $this->barChart(
        [
          ['name' => 'Completed', 'data' => array_column($withSessions, 'completed')],
          ['name' => 'Not logged', 'data' => array_column($withSessions, 'missed')],
          ['name' => 'Cancelled', 'data' => array_column($withSessions, 'cancelled')],
        ],
        array_column($withSessions, 'name'),
        true, 'Sessions',
      ) : null,
    ])->extends('layouts.app');
  }
}
