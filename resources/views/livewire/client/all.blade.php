<div>
  <div class="card">
    <div class="card-body">
      <div>

        @can('view clients')
          <div class="input-group mb-3">
            <input type="text" class="form-control" placeholder="Search Client" aria-label="Search Client"
                   aria-describedby="search-button" wire:model.live.debounce.500ms="clientName">
            <button class="btn btn-outline-primary" type="button" id="search-button">Search</button>
          </div>
          @if($canSeeMemberships)
            <div class="row mb-3">
              <div class="col-md-4">
                <select class="form-select" wire:model.live="membershipStatus" aria-label="Filter by membership status">
                  <option value="">All membership statuses</option>
                  @foreach($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                  @endforeach
                </select>
              </div>
            </div>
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
            <th> Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @foreach($clients as $client)
            <tr>

              <td>
                {{$client->name }}
              </td>
              <td>
                {{$client->telephone }}
              </td>
              <td>
                {{$client->email }}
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
              <td>
                <a href="{{route('clients.show',['client'=>$client->id])}}" class="btn btn-icon btn-primary ">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @can('update', $client)
                  <a href="{{route('clients.edit',['client'=>$client->id])}}" class="btn btn-icon btn-warning">
                    <span class="tf-icons bx bx-edit"></span>
                  </a>
                @endcan
                @if($canSeeMemberships && $info['current'])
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
          @endforeach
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
