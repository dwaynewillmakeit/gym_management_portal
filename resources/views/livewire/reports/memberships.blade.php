@php use App\Support\Money; $s = $report['status']; $renewal = $report['renewal']; @endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Membership Report', 'current' => 'reports.memberships'])

  <h6 class="text-muted mb-2">Clients on {{ $report['statusDay']->format('M d, Y') }}</h6>
  <div class="row">
    @foreach([
      ['Active clients', $s['active'], 'With a current membership'],
      ['Expiring soon', $s['expiring'], 'In their warning window, not renewed'],
      ['Upcoming', $s['upcoming'], 'Membership starts later'],
      ['Expired', $s['expired'], 'All memberships ended'],
    ] as [$label, $value, $hint])
      <div class="col-6 col-md-3 mb-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <h3 class="mb-1">{{ $value }}</h3>
            <span class="d-block">{{ $label }}</span>
            <small class="text-muted">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <h6 class="text-muted mb-2">In the period</h6>
  <div class="row">
    @foreach([
      ['Purchases', $report['purchases'], 'New memberships paid in the period'],
      ['Renewals', $report['renewals'], 'Renewals paid in the period'],
      ['Cancellations', $report['cancellations'], 'Memberships cancelled in the period'],
      ['Refunds', $report['refunds'], $canSeeMoney && $report['refunds'] ? Money::formatCents($report['refundCents']) . ' paid back in the period' : 'Refunds dated in the period'],
      ['New clients', $report['newClients'], 'Client records added'],
      ['Renewal rate', $renewal['rate'] === null ? '—' : $renewal['rate'] . '%', $renewal['ended']
        ? "{$renewal['renewed']} of {$renewal['ended']} memberships that ended renewed within {$report['graceDays']} days"
        : 'No memberships ended in the period yet'],
    ] as [$label, $value, $hint])
      <div class="col-6 col-md-4 col-xxl-2 mb-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <h3 class="mb-1 text-nowrap">{{ $value }}</h3>
            <span class="d-block">{{ $label }}</span>
            <small class="text-muted">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row">
    <div class="col-lg-7 mb-4">
      <div class="card h-100">
        <h5 class="card-header">By month</h5>
        @if($chart)
          <div class="card-body pb-0">
            @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'mem-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
          </div>
        @endif
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead><tr><th>Month</th><th class="text-end">Purchases</th><th class="text-end">Renewals</th><th class="text-end">Cancellations</th></tr></thead>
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
      </div>
    </div>

    <div class="col-lg-5 mb-4">
      <div class="card h-100">
        <h5 class="card-header">By plan</h5>
        <div class="table-responsive text-nowrap">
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
      </div>
    </div>
  </div>
</div>
