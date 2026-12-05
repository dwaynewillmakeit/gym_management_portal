@php use App\Support\Money; $s = $report['status']; $renewal = $report['renewal']; @endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Membership Report', 'current' => 'reports.memberships'])

  <h6 class="text-muted text-uppercase small fw-semibold mb-2">Clients on {{ $report['statusDay']->format('M d, Y') }}</h6>
  <div class="row g-3 mb-4">
    @foreach([
      ['Active clients', $s['active'], 'With a current membership', 'bx-user-check', 'success', 'text-success'],
      ['Expiring soon', $s['expiring'], 'In their warning window, not renewed', 'bx-time-five', 'warning', 'text-warning'],
      ['Upcoming', $s['upcoming'], 'Membership starts later', 'bx-calendar-event', 'info', ''],
      ['Expired', $s['expired'], 'All memberships ended', 'bx-user-x', 'danger', 'text-danger'],
    ] as [$label, $value, $hint, $icon, $colour, $valueClass])
      <div class="col-6 col-md-3">
        @include('livewire.reports.partials.kpi')
      </div>
    @endforeach
  </div>

  <h6 class="text-muted text-uppercase small fw-semibold mb-2">In the period</h6>
  <div class="row g-3 mb-4">
    @foreach([
      ['New memberships', $report['purchases'], 'Memberships sold in the period, not renewals', 'bx-shopping-bag', 'primary', ''],
      ['Renewals', $report['renewals'], 'Renewals paid in the period', 'bx-refresh', 'primary', ''],
      ['Cancellations', $report['cancellations'], 'Memberships cancelled in the period', 'bx-x-circle', 'secondary', ''],
      ['Refunds', $report['refunds'], $canSeeMoney && $report['refunds'] ? Money::formatCents($report['refundCents']) . ' paid back in the period' : 'Refunds dated in the period', 'bx-undo', 'warning', ''],
      ['New clients', $report['newClients'], 'Client records added', 'bx-user-plus', 'info', ''],
      ['Renewal rate', $renewal['rate'] === null ? '—' : $renewal['rate'] . '%', $renewal['ended']
        ? "{$renewal['renewed']} of {$renewal['ended']} memberships that ended renewed within {$report['graceDays']} days"
        : 'No memberships ended in the period yet', 'bx-trending-up', 'success', 'text-success'],
    ] as [$label, $value, $hint, $icon, $colour, $valueClass])
      <div class="col-6 col-md-4 col-xxl-2">
        @include('livewire.reports.partials.kpi')
      </div>
    @endforeach
  </div>

  <div class="row">
    <div class="col-lg-7 mb-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-0">By month</h5>
          <small class="text-muted">New memberships, renewals and cancellations</small>
        </div>
        @if($chart)
          <div class="card-body pb-0">
            @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'mem-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
          </div>
        @endif
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-sm">
            <thead><tr><th>Month</th><th class="text-end">New</th><th class="text-end">Renewals</th><th class="text-end">Cancellations</th></tr></thead>
            <tbody>
            @foreach($report['monthly'] as $m)
              <tr wire:key="mm-{{ $m['month']->format('Y-m') }}">
                <td>{{ $m['month']->format('M Y') }}</td>
                <td class="text-end">{{ $m['purchases'] }}</td>
                <td class="text-end">{{ $m['renewals'] }}</td>
                <td class="text-end">{{ $m['cancellations'] }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @foreach(array_reverse($report['monthly']) as $m)
            <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="mm-phone-{{ $m['month']->format('Y-m') }}">
              <span class="fw-semibold">{{ $m['month']->format('M Y') }}</span>
              <small class="text-muted">{{ $m['purchases'] }} new · {{ $m['renewals'] }} renewed · {{ $m['cancellations'] }} cancelled</small>
            </li>
          @endforeach
        </ul>
      </div>
    </div>

    <div class="col-lg-5 mb-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-0">By plan</h5>
          <small class="text-muted">Sold in the period and active on {{ $report['statusDay']->format('M d') }}</small>
        </div>
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-sm">
            <thead><tr><th>Plan</th><th class="text-end">Sold in period</th><th class="text-end">Active on {{ $report['statusDay']->format('M d') }}</th></tr></thead>
            <tbody>
            @forelse($report['byPlan'] as $i => $p)
              <tr wire:key="mp-{{ $i }}"><td>{{ $p['name'] }}</td><td class="text-end">{{ $p['sold'] }}</td><td class="text-end">{{ $p['active'] }}</td></tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-3">No memberships sold or active.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @forelse($report['byPlan'] as $i => $p)
            <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="mp-phone-{{ $i }}">
              <span class="fw-semibold">{{ $p['name'] }}</span>
              <small class="text-muted">{{ $p['sold'] }} sold · {{ $p['active'] }} active</small>
            </li>
          @empty
            <li class="list-group-item text-center text-muted py-3">No memberships sold or active.</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
</div>
