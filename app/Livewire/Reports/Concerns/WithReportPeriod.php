<?php

namespace App\Livewire\Reports\Concerns;

use App\Support\Reports\ReportPeriod;
use Livewire\Attributes\Url;

/**
 * Period filter shared by the report pages (R50). The page must define
 * ABILITY (the Gate ability checked on mount, every request and export).
 */
trait WithReportPeriod
{
  #[Url(as: 'period', except: ReportPeriod::DEFAULT)]
  public string $period = ReportPeriod::DEFAULT;

  #[Url(as: 'from', except: '')]
  public string $from = '';

  #[Url(as: 'to', except: '')]
  public string $to = '';

  public function mount(): void
  {
    $this->authorize(static::ABILITY);
    if (! array_key_exists($this->period, ReportPeriod::PRESETS)) {
      $this->period = ReportPeriod::DEFAULT;
    }
  }

  public function hydrate(): void
  {
    $this->authorize(static::ABILITY);
  }

  /** Start a custom range from the dates currently shown. */
  public function updatedPeriod($value): void
  {
    if ($value === 'custom' && ($this->from === '' || $this->to === '')) {
      [$from, $to] = ReportPeriod::preset(ReportPeriod::DEFAULT);
      $this->from = $from->format('Y-m-d');
      $this->to = $to->format('Y-m-d');
    }
  }

  protected function reportPeriod(): ReportPeriod
  {
    return ReportPeriod::resolve($this->period, $this->from, $this->to);
  }

  protected function csvName(string $report, ReportPeriod $period): string
  {
    return "{$report}-report-{$period->fromDate()}-to-{$period->toDate()}.csv";
  }

  /** Shared column chart options (ApexCharts), in the theme's colours. */
  protected function barChart(array $series, array $categories, bool $stacked = false, string $yTitle = ''): array
  {
    return [
      'chart' => ['type' => 'bar', 'height' => 280, 'stacked' => $stacked, 'toolbar' => ['show' => false], 'animations' => ['enabled' => false], 'fontFamily' => 'Public Sans, sans-serif'],
      'series' => $series,
      'xaxis' => ['categories' => $categories],
      'yaxis' => ['title' => ['text' => $yTitle], 'decimalsInFloat' => 0],
      'plotOptions' => ['bar' => ['columnWidth' => '50%', 'borderRadius' => 2]],
      'colors' => ['#696cff', '#03c3ec', '#ff3e1d', '#71dd37'],
      'legend' => ['show' => count($series) > 1],
      'dataLabels' => ['enabled' => false],
    ];
  }
}
