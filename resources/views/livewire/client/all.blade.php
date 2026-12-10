<div>
  {{-- Clients list (redesign C90): design columns, expiry under the plan, trainer under the name, one context action per row; cards on phones. --}}
  <div class="card">
    @can('viewAny', App\Models\Client::class)
      <div class="card-header border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
          <div>
            <h5 class="mb-1">
              {{ $onlyAssigned ? 'My Clients' : 'Clients' }}
              @if($onlyAssigned)
                <span class="badge bg-label-primary ms-1">{{ $clients->total() }}{{ in_array($clientStatus, ['active', 'inactive'], true) ? ' '.$clientStatus : '' }}</span>
              @endif
            </h5>
            <p class="text-muted small mb-0">
              @if($onlyAssigned)
                <span class="d-none d-md-inline">Showing the clients currently assigned to you or in the groups you lead.</span><span class="d-md-none">Assigned &amp; group clients</span>
              @else
                Search members, check membership status, or jump straight to logging a workout.
              @endif
            </p>
          </div>
          @if($canAdd)
            <a href="{{ route('clients.create') }}" class="btn btn-primary">
              <i class="bx bx-user-plus me-1"></i> Add Client
            </a>
          @endif
        </div>
        @if($onlyAssigned)
          <div class="mb-3">@include('livewire.trainer.partials.section-pills', ['active' => 'clients'])</div>
        @endif

        <div class="row g-2">
          <div class="{{ $canSeeMemberships && $canSeeTrainers && ! $onlyAssigned ? 'col-md-5' : 'col-md-6' }}">
            <div class="input-group input-group-merge">
              <span class="input-group-text"><i class="bx bx-search"></i></span>
              <input type="text" class="form-control" placeholder="{{ $onlyAssigned ? 'Search assigned clients…' : 'Search by name' }}" aria-label="Search clients"
                     wire:model.live.debounce.500ms="clientName">
            </div>
          </div>
          <div class="col-md-2">
            <select class="form-select" wire:model.live="clientStatus" aria-label="Filter by client status">
              <option value="active">Active clients</option>
              <option value="inactive">Inactive clients</option>
              <option value="all">All clients</option>
            </select>
          </div>
          @if($canSeeMemberships)
            <div class="col-md-3">
              <select class="form-select" wire:model.live="membershipStatus" aria-label="Filter by membership status">
                <option value="">All membership statuses</option>
                @foreach($statuses as $s)
                  <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
              </select>
            </div>
          @endif
          @if($canSeeTrainers && ! $onlyAssigned)
            <div class="col-md-2">
              <select class="form-select" wire:model.live="trainerFilter" aria-label="Filter by trainer">
                <option value="">All trainers</option>
                @foreach($trainers as $t)
                  <option value="{{ $t->id }}">{{ $t->user->name }}{{ $t->is_active ? '' : ' (inactive)' }}</option>
                @endforeach
              </select>
            </div>
          @endif
        </div>
      </div>

      @php
        $emptyText = $onlyAssigned && $clientName === '' && $clientStatus === 'active' && $membershipStatus === ''
          ? 'No clients are assigned to you yet.' : 'No clients match your filters.';
        // One context action per row: Log (current member, user may log), else Renew / Sell.
        $rowAction = function ($client) use ($canSeeMemberships, $membershipInfo, $canLog) {
          if (! $client->isActive()) {
            return null; // inactive clients can't be sold a membership or logged until reactivated (R18, R43)
          }
          $info = $canSeeMemberships ? $membershipInfo[$client->id] : null;
          $current = in_array($info['status'] ?? null, [\App\Enums\ClientMembershipStatus::Active, \App\Enums\ClientMembershipStatus::Upcoming], true);
          if (($canLog[$client->id] ?? false) && ($current || ! $canSeeMemberships)) {
            return ['Log', 'Log workout', route('workout-logs.create', ['client' => $client->id]), 'btn-outline-primary', 'bx-dumbbell'];
          }
          if ($info && $info['current'] && auth()->user()->can('renew memberships')) {
            return ['Renew', 'Renew membership', route('memberships.renew', ['client' => $client->id]), 'btn-outline-warning', 'bx-refresh'];
          }
          if ($info && ! $info['current'] && auth()->user()->can('purchase memberships')) {
            return ['Sell', 'Sell membership', route('memberships.purchase', ['client' => $client->id]), 'btn-outline-success', 'bx-cart-add'];
          }
          return ($canLog[$client->id] ?? false)
            ? ['Log', 'Log workout', route('workout-logs.create', ['client' => $client->id]), 'btn-outline-primary', 'bx-dumbbell']
            : null;
        };
        $trainerNames = fn ($client) => $canSeeTrainers
          ? $client->trainerAssignments->map(fn ($a) => $a->trainer->user->name)->sort()->join(', ')
          : '';
      @endphp

      {{-- Desktop / tablet: table --}}
      <div class="table-responsive text-nowrap d-none d-md-block">
        <table class="table table-hover mb-0">
          <thead>
          <tr>
            <th>Client</th>
            <th>Contact</th>
            @if($canSeeMemberships)
              <th>Membership</th>
              <th>Plan</th>
            @endif
            <th class="text-end">Actions</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($clients as $client)
            @php $info = $canSeeMemberships ? $membershipInfo[$client->id] : null; $action = $rowAction($client); $trainer = $trainerNames($client); @endphp
            <tr wire:key="client-row-{{ $client->id }}">
              <td>
                <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="fw-semibold">{{ $client->name }}</a>
                @unless($client->isActive())
                  <span class="badge {{ $client->status->badgeClass() }} ms-1">{{ $client->status->label() }}</span>
                @endunless
                @if($trainer !== '')
                  <small class="d-block text-muted"><i class="bx bx-dumbbell bx-xs me-1"></i>{{ $trainer }}</small>
                @endif
              </td>
              <td>
                <span class="d-block">{{ $client->telephone }}</span>
                <small class="text-muted">{{ $client->email ?: 'No email on file' }}</small>
              </td>
              @if($canSeeMemberships)
                <td><span class="badge {{ $info['status']->badgeClass() }}">{{ $info['status']->label() }}</span></td>
                <td>
                  @if($info['current'])
                    <span class="d-block">{{ $info['current']->plan_name }}</span>
                    <small class="text-muted">{{ $info['current']->end_date->lt(\App\Support\BusinessDate::today()) ? 'ended' : 'ends' }} {{ $info['current']->end_date->format('M d, Y') }}</small>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
              @endif
              <td class="text-end">
                <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-secondary">View</a>
                @if($action)
                  <a href="{{ $action[2] }}" class="btn btn-sm {{ $action[3] }}" title="{{ $action[1] }}">{{ $action[0] }}</a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $canSeeMemberships ? 5 : 3 }}" class="text-center text-muted py-4">{{ $emptyText }}</td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>

      {{-- Phones: cards; staff limited to their own clients get the emergency contact and icon buttons (C108) --}}
      <div class="list-group list-group-flush d-md-none">
        @forelse($clients as $client)
          @php $info = $canSeeMemberships ? $membershipInfo[$client->id] : null; $action = $rowAction($client); @endphp
          @if($onlyAssigned)
            @include('livewire.client.partials.assigned-card')
            @continue
          @endif
          <div class="list-group-item py-3" wire:key="client-card-{{ $client->id }}">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
              <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="fw-semibold">{{ $client->name }}</a>
              @if($info)
                <span class="badge {{ $info['status']->badgeClass() }}">{{ $info['status']->label() }}</span>
              @elseif(! $client->isActive())
                <span class="badge {{ $client->status->badgeClass() }}">{{ $client->status->label() }}</span>
              @endif
            </div>
            <small class="text-muted d-block mb-2">
              {{ collect([$info['current']?->plan_name ?? null, $client->telephone])->filter()->join(' · ') }}
            </small>
            <div class="d-flex gap-2">
              <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-secondary flex-fill">View Profile</a>
              @if($action)
                <a href="{{ $action[2] }}" class="btn btn-sm {{ $action[3] }} flex-fill">
                  <i class="bx {{ $action[4] }} me-1"></i>{{ $action[1] }}
                </a>
              @endif
            </div>
          </div>
        @empty
          <div class="list-group-item text-center text-muted py-4">{{ $emptyText }}</div>
        @endforelse
      </div>

      @if($clients->hasPages() || $clients->total() > 0)
        <div class="card-footer border-top pt-3 pb-0">
          {{ $clients->links() }}
        </div>
      @endif
    @else
      <div class="card-body">
        <h4 class="text-center text-secondary mb-0">You don't have permission to view Clients' records</h4>
      </div>
    @endcan
  </div>
</div>
