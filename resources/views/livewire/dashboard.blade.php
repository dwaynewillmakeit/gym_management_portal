@php use App\Support\Money; @endphp
<div>
  <div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h5 class="card-title text-primary mb-1">Hi {{ auth()->user()->name }}</h5>
        <span class="text-muted">{{ $today->format('l, M d, Y') }}</span>
      </div>
      @if($quickActions->isNotEmpty())
        <div class="d-flex flex-wrap gap-2" aria-label="Quick actions">
          @foreach($quickActions as [$label, $icon, $url])
            <a href="{{ $url }}" class="btn btn-sm {{ $loop->first ? 'btn-primary' : 'btn-outline-primary' }}">
              <span class="tf-icons bx {{ $icon }} me-1"></span>{{ $label }}
            </a>
          @endforeach
        </div>
      @endif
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
            <h5 class="mb-0">Today's schedule</h5>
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
              ])
            @endif
            @if($schedule['others']->isNotEmpty())
              @if($schedule['hasProfile'])
                <h6 class="text-muted text-uppercase small mt-3">Other sessions</h6>
              @endif
              @include('livewire.dashboard.session-rows', ['rows' => $schedule['others'], 'emptyText' => null])
            @endif
          </div>
        </div>
      </div>
    @endif

    @if($memberships = $cards['memberships'])
      <div class="col-lg-6 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Memberships</h5>
            <a href="{{ route('memberships.overview') }}" class="btn btn-sm btn-outline-secondary">Overview</a>
          </div>
          <div class="card-body">
            <div class="row text-center mb-3">
              @foreach([
                ['Active clients', $memberships['active'], 'active', 'text-success'],
                ['Expiring soon', $memberships['expiring'], 'expiring', 'text-warning'],
                ['Expired', $memberships['expired'], 'expired', 'text-danger'],
              ] as [$label, $value, $status, $class])
                <div class="col-4">
                  @can('viewAny', App\Models\Client::class)
                    <a href="{{ route('clients.all', ['membership' => $status, 'status' => 'all']) }}" class="d-block text-body">
                      <h3 class="mb-0 {{ $class }}">{{ $value }}</h3>
                      <small>{{ $label }}</small>
                    </a>
                  @else
                    <h3 class="mb-0 {{ $class }}">{{ $value }}</h3>
                    <small>{{ $label }}</small>
                  @endcan
                </div>
              @endforeach
            </div>
            <h6 class="text-muted text-uppercase small">Expiring next</h6>
            <ul class="list-unstyled mb-0">
              @forelse($memberships['expiringSoon'] as $m)
                <li class="d-flex justify-content-between border-bottom py-2" wire:key="dash-expiring-{{ $m->id }}">
                  <a href="{{ route('memberships.show', ['membership' => $m->id]) }}">{{ $m->client?->name }}</a>
                  <span class="text-muted text-nowrap ms-2">{{ $m->plan_name }} · ends {{ $m->end_date->format('M d') }}</span>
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
            <h5 class="mb-0">This month's money <small class="text-muted fs-6">{{ $today->format('F Y') }}</small></h5>
            <a href="{{ route('finance.summary') }}" class="btn btn-sm btn-outline-secondary">Finance summary</a>
          </div>
          <div class="card-body">
            <div class="row text-center mb-2">
              @foreach([
                ['Income', Money::formatSignedCents($money['month']['incomeCents']), ''],
                ['Refunds', Money::formatCents($money['month']['refundCents']), ''],
                ['Expenses', Money::formatCents($money['month']['expenseCents']), ''],
                ['Net', Money::formatSignedCents($money['month']['netCents']), $money['month']['netCents'] < 0 ? 'text-danger' : 'text-success'],
              ] as [$label, $value, $class])
                <div class="col-6 col-xxl-3 mb-2">
                  <span class="fw-semibold d-block {{ $class }}">{{ $value }}</span>
                  <small class="text-muted">{{ $label }}</small>
                </div>
              @endforeach
            </div>
            <small class="text-muted d-block">Income is membership payments minus refunds plus other income.</small>
            @include('livewire.progress.partials.chart', ['options' => $money['chart'], 'key' => 'dash-money-' . md5(json_encode($money['chart']['series']))])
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
