@php use App\Support\Money; @endphp
<div>
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="py-2 mb-0">Membership Overview <small class="text-muted fs-6">{{ $today->format('M d, Y') }}</small></h4>
    <div>
      @if($canPurchase)
        <a href="{{ route('memberships.purchase') }}" class="btn btn-sm btn-primary">Purchase membership</a>
      @endif
      <a href="{{ route('memberships.all', ['status' => 'expiring', 'sort' => 'end_asc']) }}" class="btn btn-sm btn-outline-warning">Expiring memberships</a>
      <a href="{{ route('memberships.all') }}" class="btn btn-sm btn-outline-secondary">All memberships</a>
      @if($canViewPlans)
        <a href="{{ route('memberships.plans') }}" class="btn btn-sm btn-outline-secondary">Membership plans</a>
      @endif
    </div>
  </div>

  <div class="row">
    @foreach([
      ['Active clients', $metrics['active'], 'Clients with a current membership', 'active'],
      ['Expiring soon', $metrics['expiring'], 'Clients in their warning window, not yet renewed', 'expiring'],
      ['Upcoming', $metrics['upcoming'], 'Clients whose membership starts later', 'upcoming'],
      ['Expired', $metrics['expired'], 'Clients whose memberships have all ended', 'expired'],
      ['Purchases this month', $metrics['purchases'], 'New memberships sold (not cancelled)', null],
      ['Renewals this month', $metrics['renewals'], 'Renewals sold (not cancelled)', null],
    ] as [$label, $value, $hint, $status])
      <div class="col-6 col-md-4 col-xl-2 mb-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <h2 class="mb-1">{{ $value }}</h2>
            <span class="d-block">{{ $label }}</span>
            <small class="text-muted">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  @if($income !== null)
    <div class="row">
      <div class="col-md-4 mb-4">
        <div class="card">
          <div class="card-body">
            <span class="d-block">Membership income this month</span>
            <h3 class="mb-0">{{ Money::format($income) }}</h3>
            <small class="text-muted">Payments for memberships sold through this system (legacy payments excluded)</small>
          </div>
        </div>
      </div>
    </div>
  @endif

  <div class="row">
    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <h5 class="card-header">Approaching expiry</h5>
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead><tr><th>Client</th><th>Plan</th><th>Expires</th><th></th></tr></thead>
            <tbody>
            @forelse($expiringSoon as $m)
              <tr wire:key="exp-{{ $m->id }}">
                <td>{{ $m->client->name }}<small class="text-muted d-block">{{ $m->client->telephone }}</small></td>
                <td>{{ $m->plan_name }}</td>
                <td>{{ $m->end_date->format('M d, Y') }}</td>
                <td><a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="btn btn-sm btn-outline-primary">View</a></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-3">No memberships are about to expire.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <h5 class="card-header">Active memberships by plan</h5>
        <div class="card-body">
          @php $totalActive = $byPlan->sum('total'); @endphp
          @forelse($byPlan as $row)
            <div class="mb-3">
              <div class="d-flex justify-content-between"><span>{{ $row->plan_name }}</span><span>{{ $row->total }}</span></div>
              <div class="progress" style="height: 6px;">
                <div class="progress-bar" role="progressbar" style="width: {{ $totalActive ? round($row->total / $totalActive * 100) : 0 }}%"></div>
              </div>
            </div>
          @empty
            <p class="text-muted mb-0">No active memberships.</p>
          @endforelse
        </div>
      </div>
    </div>

    @foreach(['Recent purchases' => $recentPurchases, 'Recent renewals' => $recentRenewals] as $title => $list)
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <h5 class="card-header">{{ $title }}</h5>
          <div class="table-responsive text-nowrap">
            <table class="table table-sm">
              <thead><tr><th>Client</th><th>Plan</th><th>Period</th><th>Status</th></tr></thead>
              <tbody>
              @forelse($list as $m)
                <tr wire:key="recent-{{ $m->id }}">
                  <td><a href="{{ route('memberships.show', ['membership' => $m->id]) }}">{{ $m->client->name }}</a></td>
                  <td>{{ $m->plan_name }}</td>
                  <td>{{ $m->start_date->format('M d') }} to {{ $m->end_date->format('M d, Y') }}</td>
                  <td><span class="badge {{ $m->status()->badgeClass() }}">{{ $m->status()->label() }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-3">None yet.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>
