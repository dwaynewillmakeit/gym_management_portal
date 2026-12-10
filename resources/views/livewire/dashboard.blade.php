@php use App\Support\Money; @endphp
<div>
  <div class="card mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Hi {{ auth()->user()->name }}</h4>
          <span class="text-muted">
            <span class="d-none d-sm-inline">{{ $today->format('l, M d, Y') }}</span><span class="d-sm-none">{{ $today->format('D, M d, Y') }}</span>
            @if($cards['schedule'])
              · {{ $cards['schedule']['count'] }} {{ $cards['schedule']['count'] === 1 ? 'session' : 'sessions' }} scheduled today
            @endif
          </span>
        </div>
        @if($quickActions->isNotEmpty())
          {{-- Three buttons on wider screens, two on phones; the rest under More (R61). --}}
          <div class="d-flex flex-wrap gap-2" aria-label="Quick actions">
            @foreach($quickActions->take(3) as [$label, $icon, $url])
              <a href="{{ $url }}" class="btn btn-sm {{ $loop->first ? 'btn-primary' : 'btn-outline-secondary' }} {{ $loop->iteration === 3 ? 'd-none d-sm-inline-block' : '' }}">
                <span class="tf-icons bx {{ $icon }} me-1"></span>{{ $label }}
              </a>
            @endforeach
            @if($quickActions->count() > 2)
              <div class="dropdown {{ $quickActions->count() === 3 ? 'd-sm-none' : '' }}">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="More quick actions">More</button>
                <ul class="dropdown-menu dropdown-menu-end">
                  @foreach($quickActions->slice(2) as [$label, $icon, $url])
                    <li class="{{ $loop->first ? 'd-sm-none' : '' }}">
                      <a class="dropdown-item" href="{{ $url }}"><span class="bx {{ $icon }} me-2"></span>{{ $label }}</a>
                    </li>
                  @endforeach
                </ul>
              </div>
            @endif
          </div>
        @endif
        </div>
      @include('livewire.trainer.partials.section-pills', ['active' => 'dashboard'])
    </div>
  </div>

  @unless($hasCards)
    <div class="card mb-4">
      <div class="card-body text-center text-muted py-5">
        <span class="bx bx-lock-alt bx-md d-block mb-2"></span>
        There is nothing on your dashboard yet. Ask an administrator for access to the areas you work in.
      </div>
    </div>
  @endunless

  <div class="row">
    @if($schedule = $cards['schedule'])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0">Today's schedule</h5>
              <small class="text-muted d-none d-sm-block">Log a session from its button</small>
            </div>
            <a href="{{ route('schedule.week') }}" class="btn btn-sm btn-outline-secondary">Week schedule</a>
          </div>
          <div class="card-body">
            @if($schedule['hasProfile'] || $schedule['others']->isEmpty())
              @if($schedule['others']->isNotEmpty())
                <h6 class="text-muted text-uppercase small">My sessions</h6>
              @endif
              @include('livewire.dashboard.session-rows', [
                'rows' => $schedule['mine'],
                'emptyText' => $schedule['hasProfile'] ? 'You have no sessions today.' : 'No sessions today.',
                'nextId' => $schedule['nextId'],
              ])
            @endif
            @if($schedule['others']->isNotEmpty())
              @if($schedule['hasProfile'])
                <h6 class="text-muted text-uppercase small mt-3">Other sessions</h6>
              @endif
              @include('livewire.dashboard.session-rows', ['rows' => $schedule['others'], 'emptyText' => null, 'nextId' => $schedule['nextId']])
            @endif
          </div>
        </div>
      </div>
    @endif

    @if(($assigned = $cards['clients']['assigned'] ?? null) !== null)
      {{-- Trainer hub (Stitch part 4): the trainer's own clients with a Log button each. --}}
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0">My assigned clients <span class="badge bg-label-primary ms-1">{{ $cards['clients']['counts']['clients'] }}</span></h5>
              <small class="text-muted d-none d-sm-block">Log a workout straight from the list</small>
            </div>
            @can('viewAny', App\Models\Client::class)
              <a href="{{ route('clients.all') }}" class="btn btn-sm btn-outline-secondary">View all</a>
            @endcan
          </div>
          <div class="card-body">
            <ul class="list-unstyled mb-0">
              @forelse($assigned as ['client' => $client, 'canView' => $canView, 'canLog' => $canLog])
                <li class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2" wire:key="dash-assigned-{{ $client->id }}">
                  <span class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm flex-shrink-0">
                      <span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($client->name) }}</span>
                    </span>
                    @if($canView)
                      <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="fw-semibold">{{ $client->name }}</a>
                    @else
                      <span class="fw-semibold">{{ $client->name }}</span>
                    @endif
                    @unless($client->isActive())
                      <span class="badge {{ $client->status->badgeClass() }}">{{ $client->status->label() }}</span>
                    @endunless
                  </span>
                  @if($canLog)
                    <a href="{{ route('workout-logs.create', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-primary">Log</a>
                  @endif
                </li>
              @empty
                <li class="text-muted">No clients are assigned to you yet.</li>
              @endforelse
            </ul>
            @if($cards['clients']['counts']['clients'] > $assigned->count())
              <small class="text-muted d-block mt-2">Showing {{ $assigned->count() }} of {{ $cards['clients']['counts']['clients'] }}.</small>
            @endif
          </div>
        </div>
      </div>
    @endif

    @if($memberships = $cards['memberships'])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0">Memberships</h5>
              <small class="text-muted d-none d-sm-block">Active status &amp; upcoming renewals</small>
            </div>
            <a href="{{ route('memberships.overview') }}" class="btn btn-sm btn-outline-secondary">Overview</a>
          </div>
          <div class="card-body">
            <div class="row g-2 text-center mb-3">
              @foreach([
                ['Active clients', $memberships['active'], 'active', 'success'],
                ['Expiring soon', $memberships['expiring'], 'expiring', 'warning'],
                ['Expired', $memberships['expired'], 'expired', 'danger'],
              ] as [$label, $value, $status, $colour])
                <div class="col-4">
                  @can('viewAny', App\Models\Client::class)
                    <a href="{{ route('clients.all', ['membership' => $status, 'status' => 'all']) }}" class="d-block rounded py-2 bg-label-{{ $colour }}">
                      <h3 class="mb-0 text-{{ $colour }}">{{ $value }}</h3>
                      <small class="text-uppercase fw-semibold">{{ $label }}</small>
                    </a>
                  @else
                    <div class="rounded py-2 bg-label-{{ $colour }}">
                      <h3 class="mb-0 text-{{ $colour }}">{{ $value }}</h3>
                      <small class="text-uppercase fw-semibold">{{ $label }}</small>
                    </div>
                  @endcan
                </div>
              @endforeach
            </div>
            <h6 class="text-muted text-uppercase small">Expiring next</h6>
            {{-- Phones show only the first one (R61); the Overview button lists them all. --}}
            <ul class="list-unstyled mb-0">
              @forelse($memberships['expiringSoon'] as $m)
                <li class="{{ $loop->first ? 'd-flex' : 'd-none d-sm-flex' }} justify-content-between align-items-center gap-2 border-bottom py-2" wire:key="dash-expiring-{{ $m->id }}">
                  <span>
                    <a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="fw-semibold">{{ $m->client?->name }}</a>
                    <small class="d-block d-sm-none text-muted">{{ $m->plan_name }} · {{ $m->end_date->isSameDay($today) ? 'ends today' : 'ends '.$m->end_date->format('M d') }}</small>
                  </span>
                  <span class="d-flex align-items-center gap-2">
                    @if($m->end_date->isSameDay($today))
                      <span class="badge bg-label-warning text-nowrap d-none d-sm-inline-block">{{ $m->plan_name }} · ends today</span>
                    @else
                      <span class="text-muted text-nowrap d-none d-sm-inline">{{ $m->plan_name }} · ends {{ $m->end_date->format('M d') }}</span>
                    @endif
                    @if($m->client)
                      @can('renew', [App\Models\Membership::class, $m->client])
                        <a href="{{ route('memberships.renew', ['client' => $m->client_id]) }}" class="btn btn-sm btn-outline-primary">Renew</a>
                      @endcan
                    @endif
                  </span>
                </li>
              @empty
                <li class="text-muted">No memberships are about to expire.</li>
              @endforelse
            </ul>
          </div>
        </div>
      </div>
    @endif

    @if($money = $cards['money'])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0">This month's money</h5>
              <small class="text-muted">{{ $today->format('F Y') }} · {{ config('gym.currency') }}</small>
            </div>
            <a href="{{ route('finance.summary') }}" class="btn btn-sm btn-outline-secondary">Finance summary</a>
          </div>
          <div class="card-body">
            {{-- Full amounts from small-laptop width up; short amounts (and no refunds column) on phones. --}}
            <div class="row g-2 bg-lighter rounded mx-0 px-1 py-2 mb-2">
              @foreach([
                ['Income', $money['month']['incomeCents'], true, ''],
                ['Refunds', $money['month']['refundCents'], false, ''],
                ['Expenses', $money['month']['expenseCents'], false, ''],
                ['Net', $money['month']['netCents'], true, $money['month']['netCents'] < 0 ? 'text-danger' : 'text-success'],
              ] as [$label, $cents, $signed, $class])
                <div class="{{ $label === 'Refunds' ? 'd-none d-sm-block col-sm-3' : 'col-4 col-sm-3' }}">
                  <small class="text-muted text-uppercase fw-semibold d-block">{{ $label }}</small>
                  <span class="fw-semibold d-none d-xl-inline {{ $class }}">{{ $signed ? Money::formatSignedCents($cents) : Money::formatCents($cents) }}</span>
                  <span class="fw-semibold d-xl-none {{ $class }}">{{ Money::formatCompactCents($cents) }}</span>
                </div>
              @endforeach
            </div>
            <small class="text-muted d-block">Income is membership payments minus refunds plus other income.</small>
            <div class="d-none d-md-block">
              @include('livewire.progress.partials.chart', ['options' => $money['chart'], 'key' => 'dash-money-' . md5(json_encode($money['chart']['series']))])
            </div>
          </div>
        </div>
      </div>
    @endif

    @if($clients = $cards['clients'])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <h5 class="card-header">{{ $clients['counts'] ? 'My clients & recent logs' : 'Recent workout logs' }}</h5>
          <div class="card-body">
            @if($clients['counts'])
              <div class="row text-center mb-3">
                <div class="col-6">
                  <h3 class="mb-0">{{ $clients['counts']['clients'] }}</h3>
                  <small>Assigned clients</small>
                </div>
                <div class="col-6">
                  <h3 class="mb-0">{{ $clients['counts']['groups'] }}</h3>
                  <small>Groups I lead</small>
                </div>
              </div>
            @endif
            @if($clients['logs'] !== null)
              @if($clients['counts'])
                <h6 class="text-muted text-uppercase small">Recent logs</h6>
              @endif
              <ul class="list-unstyled mb-0">
                @forelse($clients['logs'] as $log)
                  <li class="d-flex justify-content-between border-bottom py-2" wire:key="dash-log-{{ $log->id }}">
                    <span>
                      <a href="{{ route('workout-logs.show', ['log' => $log->id]) }}">{{ $log->name }}</a>
                      <small class="text-muted d-block">{{ $log->client?->name }} · {{ $log->exercises_count }} {{ $log->exercises_count === 1 ? 'exercise' : 'exercises' }}</small>
                    </span>
                    <span class="text-muted text-nowrap ms-2">{{ $log->performed_on->format('M d') }}</span>
                  </li>
                @empty
                  <li class="text-muted">No workouts logged yet.</li>
                @endforelse
              </ul>
            @endif
          </div>
        </div>
      </div>
    @endif
  </div>
</div>
