@php use App\Support\Money; @endphp
<div>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Memberships</h5>
      @if($canPurchase)
        <a href="{{ route('memberships.purchase') }}" class="btn btn-secondary"><span class="tf-icons bx bx-plus"></span> Purchase Membership</a>
      @endif
    </div>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-4">
          <input type="text" class="form-control" placeholder="Client name, email or phone" aria-label="Search"
                 wire:model.live.debounce.500ms="search">
        </div>
        <div class="col-md-3">
          <select class="form-select" wire:model.live="plan" aria-label="Plan">
            <option value="">All plans</option>
            @foreach($plans as $p)
              <option value="{{ $p->id }}">{{ $p->name }}{{ $p->is_active ? '' : ' (inactive)' }}</option>
            @endforeach
            <option value="legacy">Legacy (plan unknown)</option>
          </select>
        </div>
        <div class="col-md-2">
          <select class="form-select" wire:model.live="status" aria-label="Status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="expiring">Expiring soon</option>
            <option value="upcoming">Upcoming</option>
            <option value="expired">Expired</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="col-md-3">
          <select class="form-select" wire:model.live="sort" aria-label="Sort">
            @foreach($sorts as $key => $s)
              <option value="{{ $key }}">{{ $s[2] }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small mb-0" for="start-from">Start from</label>
          <input type="date" id="start-from" class="form-control" wire:model.live="startFrom">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small mb-0" for="start-to">Start to</label>
          <input type="date" id="start-to" class="form-control" wire:model.live="startTo">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small mb-0" for="end-from">Expiry from</label>
          <input type="date" id="end-from" class="form-control" wire:model.live="endFrom">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small mb-0" for="end-to">Expiry to</label>
          <input type="date" id="end-to" class="form-control" wire:model.live="endTo">
        </div>
        <div class="col-md-4 d-flex align-items-end">
          @if($filtered)
            <button type="button" class="btn btn-outline-secondary" wire:click="clearFilters">Clear filters</button>
          @endif
          <span wire:loading class="spinner-border spinner-border-sm text-primary ms-2" role="status"></span>
        </div>
      </div>

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Client</th>
            <th>Plan</th>
            <th>Start</th>
            <th>Expiry</th>
            <th>Agreed price</th>
            <th>Status</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($memberships as $m)
            @php $s = $m->status(); @endphp
            <tr wire:key="membership-{{ $m->id }}">
              <td>{{ $m->client->name }}</td>
              <td>{{ $m->plan_name }}</td>
              <td>{{ $m->start_date->format('M d, Y') }}</td>
              <td>{{ $m->end_date->format('M d, Y') }}</td>
              <td>{{ Money::format($m->agreed_price) }}</td>
              <td>
                <span class="badge {{ $s->badgeClass() }}">{{ $s->label() }}</span>
                @if($m->isExpiringSoon())<span class="badge bg-label-warning">Expiring soon</span>@endif
              </td>
              <td>
                <a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="btn btn-icon btn-sm btn-primary" title="View details">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @if($canRenew && $s !== \App\Enums\MembershipStatus::Cancelled)
                  <a href="{{ route('memberships.renew', ['client' => $m->client_id]) }}" class="btn btn-sm btn-outline-primary">Renew</a>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                {{ $filtered ? 'No memberships match your filters.' : 'No memberships recorded yet.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $memberships->links() }}
  </div>
</div>
