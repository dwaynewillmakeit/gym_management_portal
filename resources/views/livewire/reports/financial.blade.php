@php
  use App\Support\Money;
  $t = $report['totals'];
  $signed = fn (int $c) => Money::formatSignedCents($c);
  $refund = fn (int $c) => $c > 0 ? '−' . Money::formatCents($c) : Money::formatCents(0);
  $share = fn (int $cents, int $total) => $total > 0 ? max(0, min(100, round($cents * 100 / $total, 1))) : 0;
@endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Financial Report', 'current' => 'reports.financial', 'currency' => true])

  {{-- Figures (Stitch part 5): full amounts from tablet width, short amounts on phones. --}}
  <div class="row g-3 mb-4">
    @foreach([
      ['Membership payments', Money::formatCents($t['membershipGrossCents']), Money::formatCompactCents($t['membershipGrossCents']), 'Payments dated in the period', 'bx-wallet', 'primary', ''],
      ['Refunds', $refund($t['refundCents']), $t['refundCents'] > 0 ? '−' . Money::formatCompactCents($t['refundCents']) : '$0', 'Refunds dated in the period', 'bx-undo', 'warning', $t['refundCents'] > 0 ? 'text-warning' : ''],
      ['Other income', Money::formatCents($t['otherIncomeCents']), Money::formatCompactCents($t['otherIncomeCents']), 'Recorded under Finance', 'bx-plus-circle', 'info', ''],
      ['Total income', $signed($t['incomeCents']), Money::formatCompactCents($t['incomeCents']), 'Payments − refunds + other income', 'bx-trending-up', 'success', 'text-success'],
      ['Expenses', Money::formatCents($t['expenseCents']), Money::formatCompactCents($t['expenseCents']), 'All expense categories', 'bx-trending-down', 'danger', 'text-danger'],
      ['Net', $signed($t['netCents']), Money::formatCompactCents($t['netCents']), $t['netCents'] < 0 ? 'Expenses exceeded income' : 'Income − expenses', 'bx-building-house', $t['netCents'] < 0 ? 'danger' : 'primary', $t['netCents'] < 0 ? 'text-danger' : 'text-primary'],
    ] as [$label, $value, $short, $hint, $icon, $colour, $valueClass])
      {{-- Six across only on extra-wide screens, so seven-figure amounts fit. --}}
      <div class="col-6 col-md-4 col-xxl-2">
        @include('livewire.reports.partials.kpi')
      </div>
    @endforeach
  </div>

  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">By month</h5>
      <small class="text-muted">Income and expenses across the period</small>
    </div>
    @if($chart)
      <div class="card-body pb-0">
        @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'fin-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
      </div>
    @endif
    <div class="table-responsive text-nowrap d-none d-md-block">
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
        <tr class="fw-semibold bg-lighter">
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
    {{-- Phones: one row per month, newest first, short amounts. --}}
    <ul class="list-group list-group-flush d-md-none">
      @foreach(array_reverse($report['monthly']) as $m)
        <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="fm-phone-{{ $m['month']->format('Y-m') }}">
          <span>
            <span class="fw-semibold d-block">{{ $m['month']->format('M Y') }}</span>
            <small class="text-muted">In {{ Money::formatCompactCents($m['incomeCents']) }} · Out {{ Money::formatCompactCents($m['expenseCents']) }}</small>
          </span>
          <span class="fw-semibold {{ $m['netCents'] < 0 ? 'text-danger' : 'text-success' }}">{{ Money::formatCompactCents($m['netCents']) }}</span>
        </li>
      @endforeach
    </ul>
  </div>

  <div class="row">
    {{-- Membership revenue: net per plan / method with a share bar; payments, gross and refunds underneath. --}}
    @foreach(['Membership revenue by plan' => 'byPlan', 'Membership revenue by payment method' => 'byMethod'] as $cardTitle => $key)
      @php $rows = $report[$key]; $netTotal = collect($rows)->sum(fn ($r) => max(0, $r['netCents'])); @endphp
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-1">
            <h5 class="mb-0">{{ $cardTitle }}</h5>
            @if(count($rows))
              <small class="text-muted text-nowrap">{{ $signed(collect($rows)->sum('netCents')) }} net</small>
            @endif
          </div>
          <div class="card-body">
            @forelse($rows as $i => $row)
              <div class="mb-3" wire:key="{{ $key }}-{{ $i }}">
                <div class="d-flex justify-content-between gap-2">
                  <span>{{ $row['name'] }} <small class="text-muted">({{ $share(max(0, $row['netCents']), $netTotal) }}%)</small></span>
                  <span class="fw-semibold text-nowrap">{{ $signed($row['netCents']) }}</span>
                </div>
                <div class="progress my-1" style="height: 6px;">
                  <div class="progress-bar" role="progressbar" style="width: {{ $share(max(0, $row['netCents']), $netTotal) }}%"></div>
                </div>
                <small class="text-muted">
                  {{ $row['payments'] }} {{ $row['payments'] === 1 ? 'payment' : 'payments' }} · gross {{ Money::formatCents($row['grossCents']) }}@if($row['refundCents'] > 0) · refunds −{{ Money::formatCents($row['refundCents']) }}@endif
                </small>
              </div>
            @empty
              <p class="text-center text-muted py-3 mb-0">No membership payments in this period.</p>
            @endforelse
          </div>
        </div>
      </div>
    @endforeach

    @foreach(['Other income by category' => ['income', 'No other income in this period.', 'otherIncomeCents', 'bg-success'], 'Expenses by category' => ['expenses', 'No expenses in this period.', 'expenseCents', 'bg-danger']] as $cardTitle => [$key, $empty, $totalKey, $barClass])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-1">
            <h5 class="mb-0">{{ $cardTitle }}</h5>
            <small class="text-muted text-nowrap">{{ Money::formatCents($t[$totalKey]) }}</small>
          </div>
          <div class="card-body">
            @forelse($t[$key] as $row)
              <div class="mb-3" wire:key="{{ $key }}-{{ $row['id'] }}">
                <div class="d-flex justify-content-between gap-2">
                  <span>{{ $row['name'] }} <small class="text-muted">({{ $share($row['cents'], $t[$totalKey]) }}%)</small></span>
                  <span class="fw-semibold text-nowrap">{{ Money::formatCents($row['cents']) }}</span>
                </div>
                <div class="progress mt-1" style="height: 6px;">
                  <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ $share($row['cents'], $t[$totalKey]) }}%"></div>
                </div>
              </div>
            @empty
              <p class="text-center text-muted py-3 mb-0">{{ $empty }}</p>
            @endforelse
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
