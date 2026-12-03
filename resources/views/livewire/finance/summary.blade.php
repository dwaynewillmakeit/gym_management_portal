@php
  use App\Support\Money;
  $share = fn (int $cents, int $total) => $total > 0 ? round($cents * 100 / $total, 1) : 0;
  $rangeParams = ['from' => $periodStart->format('Y-m-d'), 'to' => $periodEnd->format('Y-m-d')];
@endphp
<div>
  <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <h4 class="py-2 mb-0">
      Financial Summary
      <small class="text-muted fs-6">{{ $periodStart->format('M d, Y') }} – {{ $periodEnd->format('M d, Y') }}</small>
    </h4>
    <div class="d-flex flex-wrap align-items-end gap-2">
      <div>
        <label for="summary-period" class="form-label mb-1">Period</label>
        <select id="summary-period" class="form-select form-select-sm" wire:model.live="period">
          @foreach(\App\Livewire\Finance\Summary::PERIODS as $key => $label)
            <option value="{{ $key }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
      @if($period === 'custom')
        <div>
          <label for="summary-from" class="form-label mb-1">From</label>
          <input type="date" id="summary-from" class="form-control form-control-sm" wire:model.live="from">
        </div>
        <div>
          <label for="summary-to" class="form-label mb-1">To</label>
          <input type="date" id="summary-to" class="form-control form-control-sm" wire:model.live="to">
        </div>
      @endif
      <span wire:loading class="spinner-border spinner-border-sm text-muted mb-2" role="status"></span>
    </div>
  </div>

  @if($rangeError)
    <div class="alert alert-warning py-2">{{ $rangeError }}</div>
  @endif

  <div class="row">
    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="d-block">Total income</span>
          <h3 class="mb-1 text-success">{{ Money::formatSignedCents($totals['incomeCents']) }}</h3>
          <small class="text-muted">
            Membership payments {{ Money::formatCents($totals['membershipGrossCents']) }}
            @if($totals['refundCents'] > 0) − refunds {{ Money::formatCents($totals['refundCents']) }} @endif
            + other income {{ Money::formatCents($totals['otherIncomeCents']) }}
          </small>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="d-block">Total expenses</span>
          <h3 class="mb-1 text-danger">{{ Money::formatCents($totals['expenseCents']) }}</h3>
          <small class="text-muted">All expense categories</small>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="d-block">Net (income − expenses)</span>
          <h3 class="mb-1 {{ $totals['netCents'] < 0 ? 'text-danger' : 'text-primary' }}">
            {{ $totals['netCents'] < 0 ? '−' : '' }}{{ Money::formatCents(abs($totals['netCents'])) }}
          </h3>
          <small class="text-muted">{{ $totals['netCents'] < 0 ? 'Expenses exceeded income' : 'Income exceeded or matched expenses' }}</small>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Income by source</h5>
          @if($canViewIncome)
            <a href="{{ route('finance.income', $rangeParams) }}" class="btn btn-sm btn-outline-secondary">Other income</a>
          @endif
        </div>
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead><tr><th>Source</th><th class="text-end">Amount (JMD)</th><th class="text-end">Share</th></tr></thead>
            <tbody>
            <tr>
              <td>Membership payments{{ $totals['refundCents'] > 0 ? ' (after refunds)' : '' }}</td>
              <td class="text-end">{{ Money::formatSignedCents($totals['membershipCents']) }}</td>
              <td class="text-end">{{ $share($totals['membershipCents'], $totals['incomeCents']) }}%</td>
            </tr>
            @if($totals['refundCents'] > 0)
              <tr>
                <td class="text-muted ps-4">of which refunds</td>
                <td class="text-end text-muted">−{{ Money::formatCents($totals['refundCents']) }}</td>
                <td></td>
              </tr>
            @endif
            @foreach($totals['income'] as $row)
              <tr wire:key="inc-{{ $row['id'] }}">
                <td>
                  @if($canViewIncome)
                    <a href="{{ route('finance.income', $rangeParams + ['category' => $row['id']]) }}">{{ $row['name'] }}</a>
                  @else
                    {{ $row['name'] }}
                  @endif
                </td>
                <td class="text-end">{{ Money::formatCents($row['cents']) }}</td>
                <td class="text-end">{{ $share($row['cents'], $totals['incomeCents']) }}%</td>
              </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr class="fw-semibold">
              <td>Total</td>
              <td class="text-end">{{ Money::formatSignedCents($totals['incomeCents']) }}</td>
              <td></td>
            </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Expenses by category</h5>
          @if($canViewExpenses)
            <a href="{{ route('finance.expenses', $rangeParams) }}" class="btn btn-sm btn-outline-secondary">Expenses</a>
          @endif
        </div>
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead><tr><th>Category</th><th class="text-end">Amount (JMD)</th><th class="text-end">Share</th></tr></thead>
            <tbody>
            @forelse($totals['expenses'] as $row)
              <tr wire:key="exp-{{ $row['id'] }}">
                <td>
                  @if($canViewExpenses)
                    <a href="{{ route('finance.expenses', $rangeParams + ['category' => $row['id']]) }}">{{ $row['name'] }}</a>
                  @else
                    {{ $row['name'] }}
                  @endif
                </td>
                <td class="text-end">{{ Money::formatCents($row['cents']) }}</td>
                <td class="text-end">{{ $share($row['cents'], $totals['expenseCents']) }}%</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-3">No expenses recorded in this period.</td></tr>
            @endforelse
            </tbody>
            @if(count($totals['expenses']))
              <tfoot>
              <tr class="fw-semibold">
                <td>Total</td>
                <td class="text-end">{{ Money::formatCents($totals['expenseCents']) }}</td>
                <td></td>
              </tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <h5 class="card-header">Last 6 months</h5>
    <div class="table-responsive text-nowrap">
      <table class="table table-sm">
        <thead>
        <tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Net</th></tr>
        </thead>
        <tbody>
        @foreach($monthly as $row)
          <tr wire:key="month-{{ $row['month']->format('Y-m') }}">
            <td>{{ $row['month']->format('M Y') }}</td>
            <td class="text-end">{{ Money::formatSignedCents($row['incomeCents']) }}</td>
            <td class="text-end">{{ Money::formatCents($row['expenseCents']) }}</td>
            <td class="text-end {{ $row['netCents'] < 0 ? 'text-danger' : '' }}">
              {{ $row['netCents'] < 0 ? '−' : '' }}{{ Money::formatCents(abs($row['netCents'])) }}
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>
