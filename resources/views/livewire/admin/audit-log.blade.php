<div>
  {{-- Header card with the administration pills (Stitch part 6). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Audit Log</h4>
          <span class="text-muted">Who changed what and when. Entries are kept and never edited.</span>
        </div>
        <span class="badge bg-label-primary">{{ $entries->total() }} {{ $entries->total() === 1 ? 'entry' : 'entries' }}</span>
      </div>
      @include('livewire.admin.partials.section-pills', ['active' => 'audit'])
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      {{-- Event and user stay visible; the other filters fold away on phones. --}}
      <div class="row g-2 mb-2">
        <div class="col-6 col-md-2 order-md-3">
          <label for="audit-event" class="form-label">Event</label>
          <select id="audit-event" class="form-select" wire:model.live="eventFilter">
            <option value="">All events</option>
            @foreach($events as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-2 order-md-6">
          <label for="audit-user" class="form-label">User</label>
          <select id="audit-user" class="form-select" wire:model.live="userFilter">
            <option value="">All users</option>
            <option value="system">System</option>
            @foreach($users as $user)
              <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12 d-md-none">
          <button type="button" class="btn btn-sm btn-outline-secondary w-100" data-bs-toggle="collapse" data-bs-target="#audit-more-filters"
                  aria-expanded="false" aria-controls="audit-more-filters">
            <span class="bx bx-filter-alt me-1"></span>Dates, record type and ID
          </button>
        </div>
        <div class="col-12 col-md-8 order-md-1 collapse d-md-block" id="audit-more-filters" wire:ignore.self>
          <div class="row g-2">
            <div class="col-6 col-md-3">
              <label for="audit-from" class="form-label">From</label>
              <input type="date" id="audit-from" class="form-control" wire:model.live="from">
            </div>
            <div class="col-6 col-md-3">
              <label for="audit-to" class="form-label">To</label>
              <input type="date" id="audit-to" class="form-control" wire:model.live="to">
            </div>
            <div class="col-6 col-md-3">
              <label for="audit-type" class="form-label">Record type</label>
              <select id="audit-type" class="form-select" wire:model.live="typeFilter">
                <option value="">All types</option>
                @foreach($types as $type)
                  <option value="{{ $type }}">{{ Str::headline($type) }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-6 col-md-3">
              <label for="audit-record" class="form-label">Record ID</label>
              <input type="text" inputmode="numeric" id="audit-record" class="form-control" wire:model.live.debounce.500ms="recordId" placeholder="e.g. 12">
            </div>
          </div>
        </div>
      </div>
      @if($filtered)
        <div class="d-flex justify-content-end">
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearFilters">Clear filters</button>
        </div>
      @endif
      @if($rangeError)
        <div class="alert alert-warning py-2 mt-2 mb-0">{{ $rangeError }}</div>
      @endif
    </div>

    @php
      $who = fn ($entry) => $entry->user?->name ?? ($entry->user_id ? 'User #'.$entry->user_id : 'System');
      $when = fn ($entry) => $entry->created_at?->copy()->setTimezone(config('gym.timezone'));
      $emptyText = $filtered ? 'No entries match these filters.' : 'No audit entries yet.';
    @endphp

    {{-- Desktop / tablet: table --}}
    <div class="table-responsive d-none d-md-block" wire:loading.class="opacity-50">
      <table class="table">
        <thead>
        <tr>
          <th>When</th>
          <th>Event</th>
          <th>Record</th>
          <th>Changes</th>
        </tr>
        </thead>
        <tbody class="table-border-bottom-0">
        @forelse($entries as $entry)
          <tr wire:key="audit-{{ $entry->id }}">
            <td class="text-nowrap">
              {{ $when($entry)?->format('M d, Y g:i A') }}
              <small class="text-muted d-block">{{ $who($entry) }}{{ $entry->ip_address ? ' · '.$entry->ip_address : '' }}</small>
            </td>
            <td><span class="badge {{ $entry->eventBadge() }}">{{ $entry->eventLabel() }}</span></td>
            <td>
              @if($entry->auditable_type)
                {{ Str::headline($entry->auditable_type) }}{{ $entry->auditable_id ? ' #'.$entry->auditable_id : '' }}
                @if($entry->auditable_label)<small class="text-muted d-block">{{ $entry->auditable_label }}</small>@endif
              @else
                —
              @endif
            </td>
            <td>@include('livewire.admin.partials.audit-changes', ['suffix' => ''])</td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center text-muted py-4">{{ $emptyText }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>

    {{-- Phones: one card per entry --}}
    <ul class="list-group list-group-flush d-md-none" wire:loading.class="opacity-50">
      @forelse($entries as $entry)
        <li class="list-group-item" wire:key="audit-card-{{ $entry->id }}">
          <div class="d-flex justify-content-between align-items-center gap-2">
            <span class="badge {{ $entry->eventBadge() }}">{{ $entry->eventLabel() }}</span>
            <small class="text-muted text-nowrap">{{ $when($entry)?->format('M d, g:i A') }}</small>
          </div>
          <div class="mt-1">
            @if($entry->auditable_type)
              <span class="fw-semibold">{{ Str::headline($entry->auditable_type) }}{{ $entry->auditable_id ? ' #'.$entry->auditable_id : '' }}</span>
              @if($entry->auditable_label)<small class="text-muted"> · {{ $entry->auditable_label }}</small>@endif
            @endif
            <small class="text-muted d-block">by {{ $who($entry) }}</small>
          </div>
          <div class="mt-1">@include('livewire.admin.partials.audit-changes', ['suffix' => '-phone'])</div>
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
      @endforelse
    </ul>

    @if($entries->hasPages())
      <div class="card-footer">{{ $entries->links() }}</div>
    @endif
  </div>
</div>
