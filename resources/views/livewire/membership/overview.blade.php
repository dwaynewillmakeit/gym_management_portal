@php use App\Models\Membership; @endphp
<div>
  {{-- Page header: title, month summary, Purchase button and the membership section pills (Stitch part 4). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Membership Overview</h4>
          <span class="text-muted">
            {{ $today->format('M d, Y') }}
            <span class="d-none d-sm-inline">
              · {{ $metrics['upcoming'] }} upcoming
              · {{ $metrics['purchases'] }} {{ $metrics['purchases'] === 1 ? 'purchase' : 'purchases' }} &amp; {{ $metrics['renewals'] }} {{ $metrics['renewals'] === 1 ? 'renewal' : 'renewals' }} this month
            </span>
          </span>
        </div>
        @if($canPurchase)
          <a href="{{ route('memberships.purchase') }}" class="btn btn-sm btn-primary">
            <span class="tf-icons bx bx-plus me-1"></span><span class="d-none d-sm-inline">Purchase membership</span><span class="d-sm-none">Sell</span>
          </a>
        @endif
      </div>
      <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3" aria-label="Membership sections">
        <li class="nav-item"><a class="nav-link active text-nowrap" href="{{ route('memberships.overview') }}" aria-current="page">Overview</a></li>
        <li class="nav-item"><a class="nav-link text-nowrap" href="{{ route('memberships.all') }}">All<span class="d-none d-sm-inline"> memberships</span></a></li>
        @if($canViewPlans)
          <li class="nav-item"><a class="nav-link text-nowrap" href="{{ route('memberships.plans') }}"><span class="d-none d-sm-inline">Membership plans</span><span class="d-sm-none">Plans</span></a></li>
        @endif
      </ul>
    </div>
  </div>

  {{-- KPI cards; upcoming and this month's sales are in the header line, hidden on phones (R62). --}}
  <div class="row g-3 mb-4">
    @foreach(array_filter([
      ['Active clients', $metrics['active'], 'Clients with a current membership', 'bx-user-check', 'success'],
      ['Expiring soon', $metrics['expiring'], 'In their warning window, not yet renewed', 'bx-time-five', 'warning'],
      ['Expired', $metrics['expired'], 'Clients whose memberships have all ended', 'bx-calendar-x', 'danger'],
      $income !== null ? ['Membership income', $income, config('gym.currency').' · '.$today->format('M Y').' payments, legacy excluded', 'bx-wallet', 'primary'] : null,
    ]) as [$label, $value, $hint, $icon, $colour])
      <div class="col-6 {{ $income !== null ? 'col-xl-3' : 'col-xl-4' }}">
        <div class="card h-100">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <small class="text-muted text-uppercase fw-semibold">{{ $label }}</small>
              <span class="avatar avatar-sm d-none d-sm-inline-flex"><span class="avatar-initial rounded bg-label-{{ $colour }}"><i class="bx {{ $icon }}"></i></span></span>
            </div>
            @if($colour === 'primary')
              <h3 class="mb-1"><span class="d-none d-sm-inline">{{ $value }}</span><span class="d-sm-none">{{ $incomeCompact }}</span></h3>
            @else
              <h3 class="mb-1 text-{{ $colour }}">{{ $value }}</h3>
            @endif
            <small class="text-muted d-none d-sm-block">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="row">
    <div class="col-lg-7 mb-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0">Approaching expiry</h5>
            <small class="text-muted d-none d-sm-block">Renew before access lapses</small>
          </div>
          <a href="{{ route('memberships.all', ['status' => 'expiring', 'sort' => 'end_asc']) }}" class="btn btn-sm btn-outline-secondary">View all</a>
        </div>
        @php
          $expiryAction = fn ($m) => $m->client && auth()->user()->can('renew', [Membership::class, $m->client])
            ? ['Renew', route('memberships.renew', ['client' => $m->client_id]), 'btn-outline-primary']
            : ['View', route('memberships.show', ['membership' => $m->id]), 'btn-outline-secondary'];
        @endphp
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table">
            <thead><tr><th>Client</th><th>Plan</th><th>Expires</th><th class="text-end">Action</th></tr></thead>
            <tbody class="table-border-bottom-0">
            @forelse($expiringSoon as $m)
              @php [$actionLabel, $actionUrl, $actionClass] = $expiryAction($m); @endphp
              <tr wire:key="exp-{{ $m->id }}">
                <td>
                  <a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="fw-semibold">{{ $m->client->name }}</a>
                  <small class="text-muted d-block">{{ $m->client->telephone }}</small>
                </td>
                <td>{{ $m->plan_name }}</td>
                <td>
                  @if($m->end_date->isSameDay($today))
                    <span class="badge bg-label-warning">Today</span>
                  @else
                    {{ $m->end_date->format('M d, Y') }}
                  @endif
                </td>
                <td class="text-end"><a href="{{ $actionUrl }}" class="btn btn-sm {{ $actionClass }}">{{ $actionLabel }}</a></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-3">No memberships are about to expire.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @forelse($expiringSoon as $m)
            @php [$actionLabel, $actionUrl, $actionClass] = $expiryAction($m); @endphp
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="exp-card-{{ $m->id }}">
              <span>
                <a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="fw-semibold">{{ $m->client->name }}</a>
                <small class="text-muted d-block">{{ $m->plan_name }} · {{ $m->end_date->isSameDay($today) ? 'ends today' : 'ends '.$m->end_date->format('M d') }}</small>
              </span>
              <a href="{{ $actionUrl }}" class="btn btn-sm {{ $actionClass }}">{{ $actionLabel }}</a>
            </li>
          @empty
            <li class="list-group-item text-center text-muted py-3">No memberships are about to expire.</li>
          @endforelse
        </ul>
      </div>
    </div>

    <div class="col-lg-5 mb-4">
      <div class="card h-100">
        @php $totalActive = $byPlan->sum('total'); @endphp
        <div class="card-header">
          <h5 class="mb-0">Active by plan</h5>
          <small class="text-muted">{{ $totalActive }} active {{ $totalActive === 1 ? 'membership' : 'memberships' }}</small>
        </div>
        <div class="card-body">
          @forelse($byPlan as $row)
            <div class="mb-3">
              <div class="d-flex justify-content-between"><span>{{ $row->plan_name }}</span><span class="fw-semibold">{{ $row->total }}</span></div>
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
          <ul class="list-group list-group-flush">
            @forelse($list as $m)
              <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="recent-{{ $m->id }}">
                <span>
                  <a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="fw-semibold">{{ $m->client->name }}</a>
                  <small class="text-muted d-block">{{ $m->plan_name }} · {{ $m->start_date->format('M d') }} – {{ $m->end_date->format('M d, Y') }}</small>
                </span>
                <span class="badge {{ $m->status()->badgeClass() }}">{{ $m->status()->label() }}</span>
              </li>
            @empty
              <li class="list-group-item text-center text-muted py-3">None yet.</li>
            @endforelse
          </ul>
        </div>
      </div>
    @endforeach
  </div>
</div>
