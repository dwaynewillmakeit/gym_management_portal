<?php

namespace App\Livewire\Finance;

use App\Enums\FinanceType;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\BusinessDate;
use App\Support\Finance\FinanceSummary;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Income vs expenses for a period. The figures are passed as view data,
 * never stored in public properties.
 */
class Summary extends Component
{
  use AuthorizesRequests;

  public const PERIODS = [
    'this_month' => 'This month',
    'last_month' => 'Last month',
    'last_6_months' => 'Last 6 months',
    'this_year' => 'This year',
    'last_year' => 'Last year',
    'custom' => 'Custom range',
  ];

  #[Url(as: 'period', except: 'this_month')]
  public string $period = 'this_month';

  #[Url(as: 'from', except: '')]
  public string $from = '';

  #[Url(as: 'to', except: '')]
  public string $to = '';

  public function mount(): void
  {
    $this->authorize('viewSummary', FinanceTransaction::class);

    if (! array_key_exists($this->period, self::PERIODS)) {
      $this->period = 'this_month';
    }
  }

  /** Start the custom range from the period currently shown. */
  public function updatedPeriod($value): void
  {
    if ($value === 'custom' && ($this->from === '' || $this->to === '')) {
      [$from, $to] = $this->presetRange('this_month');
      $this->from = $from;
      $this->to = $to;
    }
  }

  public function render()
  {
    $today = BusinessDate::today();
    $rangeError = null;

    if ($this->period === 'custom') {
      if (! BusinessDate::isValid($this->from) || ! BusinessDate::isValid($this->to)) {
        $rangeError = 'Enter a valid start and end date. Showing this month instead.';
        [$from, $to] = $this->presetRange('this_month');
      } elseif ($this->from > $this->to) {
        $rangeError = 'The start date is after the end date. Showing this month instead.';
        [$from, $to] = $this->presetRange('this_month');
      } else {
        [$from, $to] = [$this->from, $this->to];
      }
    } else {
      [$from, $to] = $this->presetRange($this->period);
    }

    $user = auth()->user();

    return view('livewire.finance.summary', [
      // Not 'from' / 'to': those names belong to the public URL properties.
      'periodStart' => BusinessDate::parse($from),
      'periodEnd' => BusinessDate::parse($to),
      'totals' => FinanceSummary::forPeriod($from, $to),
      'monthly' => FinanceSummary::monthly($today, 6),
      'rangeError' => $rangeError,
      'today' => $today,
      'canViewIncome' => $user->can('viewAny', [FinanceTransaction::class, FinanceType::Income]),
      'canViewExpenses' => $user->can('viewAny', [FinanceTransaction::class, FinanceType::Expense]),
      'canAddIncome' => $user->can('viewAny', [FinanceTransaction::class, FinanceType::Income]) && $user->can('create', [FinanceTransaction::class, FinanceType::Income]),
      'canAddExpense' => $user->can('viewAny', [FinanceTransaction::class, FinanceType::Expense]) && $user->can('create', [FinanceTransaction::class, FinanceType::Expense]),
      'canManageCategories' => $user->can('viewAny', FinanceCategory::class),
    ])->extends('layouts.app');
  }

  /** @return array{0: string, 1: string} inclusive Y-m-d range */
  private function presetRange(string $period): array
  {
    $today = BusinessDate::today();

    $range = match ($period) {
      'last_month' => [$today->startOfMonth()->subMonthNoOverflow(), $today->startOfMonth()->subMonthNoOverflow()->endOfMonth()],
      // The same six calendar months as the "Last 6 months" table (this month and the five before).
      'last_6_months' => [$today->startOfMonth()->subMonthsNoOverflow(5), $today->endOfMonth()],
      'this_year' => [$today->startOfYear(), $today->endOfYear()],
      'last_year' => [$today->subYearNoOverflow()->startOfYear(), $today->subYearNoOverflow()->endOfYear()],
      default => [$today->startOfMonth(), $today->endOfMonth()],
    };

    return [$range[0]->format('Y-m-d'), $range[1]->format('Y-m-d')];
  }
}
