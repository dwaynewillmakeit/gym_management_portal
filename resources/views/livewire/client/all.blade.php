<div>
  <div class="card">
    <div class="card-body">
      <div>

        @can('viewAny', App\Models\Client::class)
          <div class="input-group mb-3">
            <input type="text" class="form-control" placeholder="Search Client" aria-label="Search Client"
                   aria-describedby="search-button" wire:model.live.debounce.500ms="clientName">
            <button class="btn btn-outline-primary" type="button" id="search-button">Search</button>
          </div>
          <div class="row mb-3 g-2">
            <div class="col-md-4">
              <select class="form-select" wire:model.live="clientStatus" aria-label="Filter by client status">
                <option value="active">Active clients</option>
                <option value="inactive">Inactive clients</option>
                <option value="all">All clients</option>
              </select>
            </div>
            @if($canSeeMemberships)
              <div class="col-md-4">
                <select class="form-select" wire:model.live="membershipStatus" aria-label="Filter by membership status">
                  <option value="">All membership statuses</option>
                  @foreach($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                  @endforeach
                </select>
              </div>
            @endif
            @if($canSeeTrainers && ! $onlyAssigned)
              <div class="col-md-4">
                <select class="form-select" wire:model.live="trainerFilter" aria-label="Filter by trainer">
                  <option value="">All trainers</option>
                  @foreach($trainers as $t)
                    <option value="{{ $t->id }}">{{ $t->user->name }}{{ $t->is_active ? '' : ' (inactive)' }}</option>
                  @endforeach
                </select>
              </div>
            @endif
          </div>
          @if($onlyAssigned)
            <p class="text-muted small mb-3">Showing the clients currently assigned to you or in the groups you lead.</p>
          @endif
      </div>
      <div class="table-responsive text-nowrap">

        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Name</th>
            <th>Tel</th>
            <th>Email</th>
            <th>Emergency Contact</th>
            <th>Emergency Contact #</th>
            @if($canSeeMemberships)
              <th>Membership</th>
              <th>Plan</th>
              <th>Expiry</th>
            @endif
            @if($canSeeTrainers)
              <th>Trainer</th>
            @endif
            <th> Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($clients as $client)
            <tr>

              <td>
                {{$client->name }}
                @unless($client->isActive())
                  <span class="badge {{ $client->status->badgeClass() }} ms-1">{{ $client->status->label() }}</span>
                @endunless
              </td>
              <td>
                {{$client->telephone }}
              </td>
              <td>
                {{ $client->email ?: '—' }}
              </td>
              <td>
                {{$client->emergency_contact_name }}
              </td>
              <td>
                {{$client->emergency_contact_number }}
              </td>
              @if($canSeeMemberships)
                @php $info = $membershipInfo[$client->id]; @endphp
                <td><span class="badge {{ $info['status']->badgeClass() }}">{{ $info['status']->label() }}</span></td>
                <td>{{ $info['current']?->plan_name ?? '—' }}</td>
                <td>{{ $info['current']?->end_date->format('M d, Y') ?? '—' }}</td>
              @endif
              @if($canSeeTrainers)
                <td>{{ $client->trainerAssignments->map(fn ($a) => $a->trainer->user->name)->sort()->join(', ') ?: '—' }}</td>
              @endif
              <td>
                <a href="{{route('clients.show',['client'=>$client->id])}}" class="btn btn-icon btn-primary ">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @can('update', $client)
                  <a href="{{route('clients.edit',['client'=>$client->id])}}" class="btn btn-icon btn-warning">
                    <span class="tf-icons bx bx-edit"></span>
                  </a>
                @endcan
                @if(! $client->isActive())
                  {{-- Inactive clients can't be sold a membership until reactivated (R18). --}}
                @elseif($canSeeMemberships && $info['current'])
                  @can('renew memberships')
                    <a href="{{ route('memberships.renew', ['client' => $client->id]) }}" class="btn btn-icon btn-success" title="Renew membership">
                      <span class="tf-icons bx bx-refresh"></span>
                    </a>
                  @endcan
                @else
                  @can('purchase memberships')
                    <a href="{{ route('memberships.purchase', ['client' => $client->id]) }}" class="btn btn-icon btn-success" title="Purchase membership">
                      <span class="tf-icons bx bx-cart-add"></span>
                    </a>
                  @endcan
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ ($canSeeMemberships ? 9 : 6) + ($canSeeTrainers ? 1 : 0) }}" class="text-center text-muted py-4">
                {{ $onlyAssigned && $clientName === '' && $clientStatus === 'active' && $membershipStatus === '' ? 'No clients are assigned to you yet.' : 'No clients match your filters.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $clients->links() }}
    @else
      <h4 class="text-center text-secondary">You don't have permission to view Clients' records</h4>
    @endcan
  </div>


</div>
