@php use App\Support\Money; use App\Enums\MembershipStatus; @endphp
<div>
  {{-- Header card with the membership section pills (Stitch part 7). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Memberships</h4>
          <span class="text-muted">{{ $memberships->total() }} {{ $memberships->total() === 1 ? 'membership' : 'memberships' }}<span class="d-none d-sm-inline">{{ $filtered ? ' match your filters' : ' · browse, filter and renew' }}</span></span>
        </div>
        @if($canPurchase)
          <a href="{{ route('memberships.purchase') }}" class="btn btn-sm btn-primary">
            <span class="tf-icons bx bx-plus me-1"></span><span class="d-none d-sm-inline">Sell membership</span><span class="d-sm-none">Sell</span>
          </a>
        @endif
      </div>
      @include('livewire.membership.partials.section-pills', ['active' => 'all'])
    </div>
  </div>

  <div class="card">
    <div class="card-body pb-2">
      {{-- Search, plan and status stay visible; sort and dates fold away on phones. --}}
      <div class="row g-2">
        <div class="col-12 col-md-4">
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-search"></i></span>
            <input type="text" class="form-control" placeholder="Client name, email or phone" aria-label="Search"
                   wire:model.live.debounce.500ms="search">
          </div>
        </div>
        <div class="col-6 col-md-3">
          <select class="form-select" wire:model.live="plan" aria-label="Plan">
            <option value="">All plans</option>
            @foreach($plans as $p)
              <option value="{{ $p->id }}">{{ $p->name }}{{ $p->is_active ? '' : ' (inactive)' }}</option>
            @endforeach
            <option value="legacy">Legacy (plan unknown)</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <select class="form-select" wire:model.live="status" aria-label="Status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="expiring">Expiring soon</option>
            <option value="upcoming">Upcoming</option>
            <option value="expired">Expired</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="col-12 d-md-none">
          <button type="button" class="btn btn-sm btn-outline-secondary w-100" data-bs-toggle="collapse" data-bs-target="#membership-more-filters"
                  aria-expanded="false" aria-controls="membership-more-filters">
            <span class="bx bx-filter-alt me-1"></span>Sort and dates
          </button>
        </div>
        <div class="col-12 col-md-3 collapse d-md-block" id="membership-more-filters" wire:ignore.self>
          <select class="form-select" wire:model.live="sort" aria-label="Sort">
            @foreach($sorts as $key => $s)
              <option value="{{ $key }}">{{ $s[2] }}</option>
            @endforeach
          </select>
          <div class="row g-2 mt-0 d-md-none">
            @include('livewire.membership.partials.date-filters', ['suffix' => '-phone', 'col' => 'col-6'])
          </div>
        </div>
      </div>
      <div class="row g-2 mt-0 d-none d-md-flex">
        @include('livewire.membership.partials.date-filters', ['suffix' => '', 'col' => 'col-md-2'])
        <div class="col-md-4 d-flex align-items-end">
          <span wire:loading class="spinner-border spinner-border-sm text-primary ms-2" role="status"></span>
        </div>
      </div>
      @if($filtered)
        <div class="d-flex justify-content-end mt-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearFilters">Clear filters</button>
        </div>
      @endif
    </div>

    @php $emptyText = $filtered ? 'No memberships match your filters.' : 'No memberships recorded yet.'; @endphp

    {{-- Desktop / tablet: table --}}
    <div class="table-responsive text-nowrap d-none d-md-block" wire:loading.class="opacity-50">
      <table class="table table-hover mb-0">
        <thead>
        <tr>
          <th>Client</th>
          <th>Plan</th>
          <th>Start</th>
          <th>Expiry</th>
          <th class="text-end">Agreed price</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody class="table-border-bottom-0">
        @forelse($memberships as $m)
          @php $s = $m->status(); @endphp
          <tr wire:key="membership-{{ $m->id }}">
            <td class="fw-semibold">{{ $m->client->name }}</td>
            <td>{{ $m->plan_name }}</td>
            <td>{{ $m->start_date->format('M d, Y') }}</td>
            <td>{{ $m->end_date->format('M d, Y') }}</td>
            <td class="text-end">{{ Money::format($m->agreed_price) }}</td>
            <td>
              <span class="badge {{ $s->badgeClass() }}">{{ $s->label() }}</span>
              @if($m->isExpiringSoon())<span class="badge bg-label-warning">Expiring soon</span>@endif
            </td>
            <td class="text-end">@include('livewire.membership.partials.row-actions')</td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">{{ $emptyText }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>

    {{-- Phones: one card per membership --}}
    <ul class="list-group list-group-flush d-md-none" wire:loading.class="opacity-50">
      @forelse($memberships as $m)
        @php $s = $m->status(); @endphp
        <li class="list-group-item" wire:key="membership-card-{{ $m->id }}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <span class="text-truncate">
              <span class="fw-semibold d-block text-truncate">{{ $m->client->name }}</span>
              <small class="text-muted">{{ $m->plan_name }} · {{ Money::format($m->agreed_price) }}</small>
            </span>
            @if($m->isExpiringSoon())
              <span class="badge bg-label-warning">Expiring soon</span>
            @else
              <span class="badge {{ $s->badgeClass() }}">{{ $s->label() }}</span>
            @endif
          </div>
          <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
            <small class="text-muted">{{ $m->start_date->format('M d, Y') }} – {{ $m->end_date->format('M d, Y') }}</small>
            <span class="d-flex gap-2">@include('livewire.membership.partials.row-actions')</span>
          </div>
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
      @endforelse
    </ul>

    @if($memberships->hasPages())
      <div class="card-footer">{{ $memberships->links() }}</div>
    @endif
  </div>
</div>
