<div>
  {{-- Header card: back link, name, status (Stitch part 8). --}}
  <div class="card mb-4">
    <div class="card-body d-flex align-items-center gap-3">
      <a href="{{ route('trainers.all') }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="All trainers" aria-label="Back to all trainers">
        <span class="tf-icons bx bx-arrow-back"></span>
      </a>
      <span class="avatar d-none d-sm-inline-flex"><span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($trainer->user->name) }}</span></span>
      <div>
        <h4 class="mb-1">{{ $trainer->user->name }}</h4>
        @if($trainer->is_active)
          <span class="badge bg-label-success">Active trainer</span>
        @else
          <span class="badge bg-label-secondary">Inactive trainer</span>
        @endif
        @unless($trainer->user->is_active)
          <span class="badge bg-label-warning">Login disabled</span>
        @endunless
        <small class="ms-1 d-none d-sm-inline"><a href="{{ route('trainers.all') }}" class="text-muted">All trainers</a></small>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="card mb-4">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <small class="text-muted d-block mb-1">Email</small>
              <h6 class="mb-0 text-break">{{ $trainer->user->email }}</h6>
            </div>
            <div class="col-6 col-md-12">
              <small class="text-muted d-block mb-1">Phone</small>
              <h6 class="mb-0">{{ $trainer->phone ?: '—' }}</h6>
            </div>
            <div class="col-6 col-md-12">
              <small class="text-muted d-block mb-1">Started on</small>
              <h6 class="mb-0">{{ $trainer->started_on?->format('M d, Y') ?? '—' }}</h6>
            </div>
            <div class="col-12">
              <small class="text-muted d-block mb-1">Specialties</small>
              <h6 class="mb-0">{{ $trainer->specialties ?: '—' }}</h6>
            </div>
            @if($trainer->bio)
              <div class="col-12">
                <small class="text-muted d-block mb-1">Bio</small>
                <p class="mb-0 text-body" style="white-space: pre-line">{{ $trainer->bio }}</p>
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="col">
      <div class="card mb-4">
        <h5 class="card-header">Current clients <span class="badge bg-label-primary ms-1">{{ $current->count() }}</span></h5>
        @php $clientEmpty = 'No clients assigned. Assign clients from their profile.'; @endphp
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-hover table-sm mb-0">
            <thead>
            <tr>
              <th>Client</th>
              <th>Telephone</th>
              <th>Assigned since</th>
            </tr>
            </thead>
            <tbody class="table-border-bottom-0">
            @forelse($current as $assignment)
              <tr wire:key="current-{{ $assignment->id }}">
                <td>@include('livewire.trainer.partials.client-name')</td>
                <td>{{ $assignment->client->telephone }}</td>
                <td>{{ $assignment->started_on->format('M d, Y') }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-4">{{ $clientEmpty }}</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @forelse($current as $assignment)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="current-card-{{ $assignment->id }}">
              <span>
                <span class="fw-semibold d-block">@include('livewire.trainer.partials.client-name')</span>
                <small class="text-muted">{{ $assignment->client->telephone }}</small>
              </span>
              <small class="text-muted text-nowrap">Since {{ $assignment->started_on->format('M d, Y') }}</small>
            </li>
          @empty
            <li class="list-group-item text-center text-muted py-4">{{ $clientEmpty }}</li>
          @endforelse
        </ul>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Training groups <span class="badge bg-label-primary ms-1">{{ $groups->count() }}</span></h5>
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-hover table-sm mb-0">
            <thead>
            <tr>
              <th>Group</th>
              <th>Members</th>
              <th>Leading since</th>
            </tr>
            </thead>
            <tbody class="table-border-bottom-0">
            @forelse($groups as $row)
              <tr wire:key="trainer-group-{{ $row->id }}">
                <td>@include('livewire.trainer.partials.group-name')</td>
                <td>{{ $row->group->current_members_count }}{{ $row->group->capacity ? ' / '.$row->group->capacity : '' }}</td>
                <td>{{ $row->started_on->format('M d, Y') }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-4">Not leading any training group.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @forelse($groups as $row)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="trainer-group-card-{{ $row->id }}">
              <span>
                <span class="fw-semibold d-block">@include('livewire.trainer.partials.group-name')</span>
                <small class="text-muted">Leading since {{ $row->started_on->format('M d, Y') }}</small>
              </span>
              <span class="badge bg-label-primary">{{ $row->group->current_members_count }}{{ $row->group->capacity ? ' / '.$row->group->capacity : '' }}</span>
            </li>
          @empty
            <li class="list-group-item text-center text-muted py-4">Not leading any training group.</li>
          @endforelse
        </ul>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Past assignments</h5>
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-sm mb-0">
            <thead>
            <tr>
              <th>Client</th>
              <th>From</th>
              <th>To</th>
              <th>Reason</th>
            </tr>
            </thead>
            <tbody class="table-border-bottom-0">
            @forelse($past as $assignment)
              <tr wire:key="past-{{ $assignment->id }}">
                <td>{{ $assignment->client->name }}</td>
                <td>{{ $assignment->started_on->format('M d, Y') }}</td>
                <td>{{ $assignment->ended_on->format('M d, Y') }}</td>
                <td class="text-wrap">
                  {{ $assignment->end_reason ?: '—' }}
                  @if($assignment->ender)<small class="text-muted d-block">by {{ $assignment->ender->name }}</small>@endif
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-4">No past assignments.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
        <ul class="list-group list-group-flush d-md-none">
          @forelse($past as $assignment)
            <li class="list-group-item" wire:key="past-card-{{ $assignment->id }}">
              <span class="fw-semibold d-block">{{ $assignment->client->name }}</span>
              <small class="text-muted d-block">{{ $assignment->started_on->format('M d, Y') }} – {{ $assignment->ended_on->format('M d, Y') }}</small>
              @if($assignment->end_reason)<small class="d-block">{{ $assignment->end_reason }}{{ $assignment->ender ? ' · by '.$assignment->ender->name : '' }}</small>@endif
            </li>
          @empty
            <li class="list-group-item text-center text-muted py-4">No past assignments.</li>
          @endforelse
        </ul>
        @if($past->hasPages())
          <div class="card-footer">{{ $past->links() }}</div>
        @endif
      </div>
    </div>
  </div>
</div>
