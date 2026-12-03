<div>
  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">Audit Log</h5>
      <small class="text-muted">Who changed what and when. Entries are kept and never edited.</small>
    </div>
    <div class="card-body">
      <div class="row g-2 mb-2">
        <div class="col-6 col-md-2">
          <label for="audit-from" class="form-label">From</label>
          <input type="date" id="audit-from" class="form-control" wire:model.live="from">
        </div>
        <div class="col-6 col-md-2">
          <label for="audit-to" class="form-label">To</label>
          <input type="date" id="audit-to" class="form-control" wire:model.live="to">
        </div>
        <div class="col-6 col-md-2">
          <label for="audit-event" class="form-label">Event</label>
          <select id="audit-event" class="form-select" wire:model.live="eventFilter">
            <option value="">All events</option>
            @foreach($events as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label for="audit-type" class="form-label">Record type</label>
          <select id="audit-type" class="form-select" wire:model.live="typeFilter">
            <option value="">All types</option>
            @foreach($types as $type)
              <option value="{{ $type }}">{{ Str::headline($type) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label for="audit-record" class="form-label">Record ID</label>
          <input type="text" inputmode="numeric" id="audit-record" class="form-control" wire:model.live.debounce.500ms="recordId" placeholder="e.g. 12">
        </div>
        <div class="col-6 col-md-2">
          <label for="audit-user" class="form-label">User</label>
          <select id="audit-user" class="form-select" wire:model.live="userFilter">
            <option value="">All users</option>
            <option value="system">System</option>
            @foreach($users as $user)
              <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <small class="text-muted">{{ $entries->total() }} {{ $entries->total() === 1 ? 'entry' : 'entries' }}</small>
        @if($filtered)
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearFilters">Clear filters</button>
        @endif
      </div>
      @if($rangeError)
        <div class="alert alert-warning py-2">{{ $rangeError }}</div>
      @endif
    </div>

    <div class="table-responsive" wire:loading.class="opacity-50">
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
          @php($fields = $entry->changedFields())
          <tr wire:key="audit-{{ $entry->id }}">
            <td class="text-nowrap">
              {{ $entry->created_at?->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }}
              <small class="text-muted d-block">{{ $entry->user?->name ?? ($entry->user_id ? 'User #'.$entry->user_id : 'System') }}{{ $entry->ip_address ? ' · '.$entry->ip_address : '' }}</small>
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
            <td>
              @if($fields === [])
                <span class="text-muted">—</span>
              @else
                <button type="button" class="btn btn-sm btn-link p-0" data-bs-toggle="collapse" data-bs-target="#audit-changes-{{ $entry->id }}"
                        aria-expanded="false" aria-controls="audit-changes-{{ $entry->id }}">
                  {{ count($fields) }} {{ count($fields) === 1 ? 'field' : 'fields' }}: {{ Str::limit(collect($fields)->map(fn ($f) => Str::headline($f))->implode(', '), 60) }}
                </button>
                <div class="collapse mt-2" id="audit-changes-{{ $entry->id }}" wire:ignore.self>
                  <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th>Field</th><th>Old</th><th>New</th></tr></thead>
                    <tbody>
                    @foreach($fields as $field)
                      @php($old = $entry->old_values[$field] ?? null)
                      @php($new = $entry->new_values[$field] ?? null)
                      <tr>
                        <td class="text-nowrap">{{ Str::headline($field) }}</td>
                        <td class="text-break">{{ is_array($old) ? implode(', ', $old) : ($old === null || $old === '' ? '—' : (is_bool($old) ? ($old ? 'Yes' : 'No') : Str::limit((string) $old, 200))) }}</td>
                        <td class="text-break">{{ is_array($new) ? implode(', ', $new) : ($new === null || $new === '' ? '—' : (is_bool($new) ? ($new ? 'Yes' : 'No') : Str::limit((string) $new, 200))) }}</td>
                      </tr>
                    @endforeach
                    </tbody>
                  </table>
                </div>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center text-muted py-4">{{ $filtered ? 'No entries match these filters.' : 'No audit entries yet.' }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($entries->hasPages())
      <div class="card-footer">{{ $entries->links() }}</div>
    @endif
  </div>
</div>
