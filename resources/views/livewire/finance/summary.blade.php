@php
  use App\Support\Money;
  $share = fn (int $cents, int $total) => $total > 0 ? round($cents * 100 / $total, 1) : 0;
  $bar = fn (float $pct) => max(0, min(100, $pct));
  $rangeParams = ['from' => $periodStart->format('Y-m-d'), 'to' => $periodEnd->format('Y-m-d')];
  $deficit = $totals['netCents'] < 0;
@endphp
<div>
  {{-- Page header: title, period, record buttons and the finance section pills (Stitch part 3). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
          <h4 class="mb-1">Financial Summary</h4>
          <span class="text-muted">{{ $periodStart->format('M d, Y') }} – {{ $periodEnd->format('M d, Y') }} · Currency: {{ config('gym.currency') }}</span>
        </div>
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

      @if($canAddIncome || $canAddExpense)
        <div class="d-flex gap-2 mt-3">
          @if($canAddIncome)
            <a href="{{ route('finance.income') }}" class="btn btn-sm btn-outline-secondary flex-fill flex-sm-grow-0">
              <span class="bx bx-plus-circle me-1"></span>Record income
            </a>
          @endif
          @if($canAddExpense)
            <a href="{{ route('finance.expenses') }}" class="btn btn-sm btn-primary flex-fill flex-sm-grow-0">
              <span class="bx bx-receipt me-1"></span>Record expense
            </a>
          @endif
        </div>
      @endif

      @if($canViewIncome || $canViewExpenses || $canManageCategories)
        <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3" aria-label="Finance sections">
          <li class="nav-item"><a class="nav-link active text-nowrap" href="{{ route('finance.summary') }}" aria-current="page">Summary</a></li>
          @if($canViewIncome)
            <li class="nav-item"><a class="nav-link text-nowrap" href="{{ route('finance.income') }}">Other Income</a></li>
          @endif
          @if($canViewExpenses)
            <li class="nav-item"><a class="nav-link text-nowrap" href="{{ route('finance.expenses') }}">Expenses</a></li>
          @endif
          @if($canManageCategories)
            <li class="nav-item"><a class="nav-link text-nowrap" href="{{ route('finance.categories') }}">Categories</a></li>
          @endif
        </ul>
      @endif
    </div>
  </div>

  @if($rangeError)
    <div class="alert alert-warning py-2">{{ $rangeError }}</div>
  @endif

  <div class="row">
    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <small class="text-muted text-uppercase fw-semibold">Total income</small>
            <span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-success"><i class="bx bx-trending-up"></i></span></span>
          </div>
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
          <div class="d-flex justify-content-between align-items-center mb-2">
            <small class="text-muted text-uppercase fw-semibold">Total expenses</small>
            <span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-danger"><i class="bx bx-trending-down"></i></span></span>
          </div>
          <h3 class="mb-1">{{ Money::formatCents($totals['expenseCents']) }}</h3>
          <small class="text-muted">
            @if($top = $totals['expenses'][0] ?? null)
              Largest: {{ $top['name'] }} {{ $share($top['cents'], $totals['expenseCents']) }}%
            @else
              All expense categories
            @endif
          </small>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <small class="text-muted text-uppercase fw-semibold">Net (income − expenses)</small>
            <span class="badge {{ $deficit ? 'bg-label-danger' : 'bg-label-success' }}">{{ $deficit ? 'Deficit' : 'Surplus' }}</span>
          </div>
          <h3 class="mb-1 {{ $deficit ? 'text-danger' : 'text-primary' }}">
            {{ $deficit ? '−' : '' }}{{ Money::formatCents(abs($totals['netCents'])) }}
          </h3>
          <small class="text-muted">{{ $deficit ? 'Expenses exceeded income' : 'Income exceeded or matched expenses' }}</small>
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
            <a href="{{ route('finance.income', $rangeParams) }}" class="small">Manage other income</a>
          @endif
        </div>
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead><tr><th>Source</th><th class="text-end">Amount (JMD)</th><th class="text-end">Share</th></tr></thead>
            <tbody>
            <tr>
              <td>
                Membership payments{{ $totals['refundCents'] > 0 ? ' (after refunds)' : '' }}
                <div class="progress mt-1" style="height: 6px;"><div class="progress-bar bg-success" style="width: {{ $bar($share($totals['membershipCents'], $totals['incomeCents'])) }}%"></div></div>
              </td>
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
                  <div class="progress mt-1" style="height: 6px;"><div class="progress-bar bg-success" style="width: {{ $bar($share($row['cents'], $totals['incomeCents'])) }}%"></div></div>
                </td>
                <td class="text-end">{{ Money::formatCents($row['cents']) }}</td>
                <td class="text-end">{{ $share($row['cents'], $totals['incomeCents']) }}%</td>
              </tr>
            @endforeach
            </tbody>
            <tfoot>
            <tr class="fw-semibold bg-lighter">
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
            <a href="{{ route('finance.expenses', $rangeParams) }}" class="small">View all expenses</a>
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
                  <div class="progress mt-1" style="height: 6px;"><div class="progress-bar bg-danger" style="width: {{ $bar($share($row['cents'], $totals['expenseCents'])) }}%"></div></div>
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
              <tr class="fw-semibold bg-lighter">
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
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Last 6 months</h5>
      <small class="text-muted">Monthly breakdown ({{ config('gym.currency') }})</small>
    </div>
    {{-- Phones: newest month first, short amounts. --}}
    <ul class="list-group list-group-flush d-md-none">
      @foreach(array_reverse($monthly) as $row)
        @php $current = $row['month']->isSameMonth($today); @endphp
        <li class="list-group-item d-flex justify-content-between align-items-center {{ $current ? 'bg-lighter' : '' }}" wire:key="month-m-{{ $row['month']->format('Y-m') }}">
          <span>
            <span class="fw-semibold">{{ $row['month']->format('M Y') }}</span>
            @if($current)<span class="badge bg-label-primary ms-1">Current</span>@endif
            <small class="text-muted d-block">In {{ Money::formatCompactCents($row['incomeCents']) }} · Out {{ Money::formatCompactCents($row['expenseCents']) }}</small>
          </span>
          <span class="fw-semibold {{ $row['netCents'] < 0 ? 'text-danger' : '' }}">{{ $row['netCents'] < 0 ? '−' : '' }}{{ Money::formatCents(abs($row['netCents'])) }}</span>
        </li>
      @endforeach
    </ul>
    <div class="table-responsive text-nowrap d-none d-md-block">
      <table class="table table-sm">
        <thead>
        <tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Net</th></tr>
        </thead>
        <tbody>
        @foreach($monthly as $row)
          @php $current = $row['month']->isSameMonth($today); @endphp
          <tr class="{{ $current ? 'bg-lighter' : '' }}" wire:key="month-{{ $row['month']->format('Y-m') }}">
            <td>
              {{ $row['month']->format('M Y') }}
              @if($current)<span class="badge bg-label-primary ms-1">Current</span>@endif
            </td>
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
