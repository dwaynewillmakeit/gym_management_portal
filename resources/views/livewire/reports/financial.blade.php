@php
  use App\Support\Money;
  $t = $report['totals'];
  $signed = fn (int $c) => Money::formatSignedCents($c);
@endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Financial Report', 'current' => 'reports.financial'])

  <div class="row">
    @foreach([
      ['Membership payments', Money::formatCents($t['membershipGrossCents']), 'Payments dated in the period', ''],
      ['Refunds', $t['refundCents'] > 0 ? '−' . Money::formatCents($t['refundCents']) : Money::formatCents(0), 'Refunds dated in the period', $t['refundCents'] > 0 ? 'text-warning' : ''],
      ['Other income', Money::formatCents($t['otherIncomeCents']), 'Recorded under Finance', ''],
      ['Total income', $signed($t['incomeCents']), 'Payments − refunds + other income', 'text-success'],
      ['Expenses', Money::formatCents($t['expenseCents']), 'All expense categories', 'text-danger'],
      ['Net', $signed($t['netCents']), $t['netCents'] < 0 ? 'Expenses exceeded income' : 'Income − expenses', $t['netCents'] < 0 ? 'text-danger' : 'text-primary'],
    ] as [$label, $value, $hint, $class])
      <div class="col-6 col-md-4 col-xl-2 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <span class="d-block">{{ $label }}</span>
            <h4 class="mb-1 text-nowrap {{ $class }}">{{ $value }}</h4>
            <small class="text-muted">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="card mb-4">
    <h5 class="card-header">By month</h5>
    @if($chart)
      <div class="card-body pb-0">
        @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'fin-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
      </div>
    @endif
    <div class="table-responsive text-nowrap">
      <table class="table table-sm">
        <thead>
        <tr>
          <th>Month</th><th class="text-end">Membership payments</th><th class="text-end">Refunds</th><th class="text-end">Other income</th>
          <th class="text-end">Total income</th><th class="text-end">Expenses</th><th class="text-end">Net</th>
        </tr>
        </thead>
        <tbody>
        @foreach($report['monthly'] as $m)
          <tr wire:key="fm-{{ $m['month']->format('Y-m') }}">
            <td>{{ $m['month']->format('M Y') }}</td>
            <td class="text-end">{{ Money::formatCents($m['membershipGrossCents']) }}</td>
            <td class="text-end">{{ $m['refundCents'] > 0 ? '−' . Money::formatCents($m['refundCents']) : '—' }}</td>
            <td class="text-end">{{ Money::formatCents($m['otherIncomeCents']) }}</td>
            <td class="text-end">{{ $signed($m['incomeCents']) }}</td>
            <td class="text-end">{{ Money::formatCents($m['expenseCents']) }}</td>
            <td class="text-end {{ $m['netCents'] < 0 ? 'text-danger' : '' }}">{{ $signed($m['netCents']) }}</td>
          </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr class="fw-semibold">
          <td>Total</td>
          <td class="text-end">{{ Money::formatCents($t['membershipGrossCents']) }}</td>
          <td class="text-end">{{ $t['refundCents'] > 0 ? '−' . Money::formatCents($t['refundCents']) : '—' }}</td>
          <td class="text-end">{{ Money::formatCents($t['otherIncomeCents']) }}</td>
          <td class="text-end">{{ $signed($t['incomeCents']) }}</td>
          <td class="text-end">{{ Money::formatCents($t['expenseCents']) }}</td>
          <td class="text-end {{ $t['netCents'] < 0 ? 'text-danger' : '' }}">{{ $signed($t['netCents']) }}</td>
        </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <div class="row">
    @foreach(['Membership revenue by plan' => ['byPlan', 'Plan'], 'Membership revenue by payment method' => ['byMethod', 'Method']] as $cardTitle => [$key, $col])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <h5 class="card-header">{{ $cardTitle }}</h5>
          <div class="table-responsive text-nowrap">
            <table class="table table-sm">
              <thead><tr><th>{{ $col }}</th><th class="text-end">Payments</th><th class="text-end">Gross</th><th class="text-end">Refunds</th><th class="text-end">Net</th></tr></thead>
              <tbody>
              @forelse($report[$key] as $i => $row)
                <tr wire:key="{{ $key }}-{{ $i }}">
                  <td>{{ $row['name'] }}</td>
                  <td class="text-end">{{ $row['payments'] }}</td>
                  <td class="text-end">{{ Money::formatCents($row['grossCents']) }}</td>
                  <td class="text-end">{{ $row['refundCents'] > 0 ? '−' . Money::formatCents($row['refundCents']) : '—' }}</td>
                  <td class="text-end">{{ $signed($row['netCents']) }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No membership payments in this period.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endforeach

    @foreach(['Other income by category' => ['income', 'No other income in this period.'], 'Expenses by category' => ['expenses', 'No expenses in this period.']] as $cardTitle => [$key, $empty])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <h5 class="card-header">{{ $cardTitle }}</h5>
          <div class="table-responsive text-nowrap">
            <table class="table table-sm">
              <thead><tr><th>Category</th><th class="text-end">Amount (JMD)</th></tr></thead>
              <tbody>
              @forelse($t[$key] as $row)
                <tr wire:key="{{ $key }}-{{ $row['id'] }}"><td>{{ $row['name'] }}</td><td class="text-end">{{ Money::formatCents($row['cents']) }}</td></tr>
              @empty
                <tr><td colspan="2" class="text-center text-muted py-3">{{ $empty }}</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
