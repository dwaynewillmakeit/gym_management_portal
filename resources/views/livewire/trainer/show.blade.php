<div>
  <div class="row">
    <div class="col-md-4">
      <div class="card mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <h5 class="card-title mb-1">{{ $trainer->user->name }}</h5>
              @if($trainer->is_active)
                <span class="badge bg-label-success mb-3">Active trainer</span>
              @else
                <span class="badge bg-label-secondary mb-3">Inactive trainer</span>
              @endif
              @unless($trainer->user->is_active)
                <span class="badge bg-label-warning mb-3">Login disabled</span>
              @endunless
            </div>
            <a href="{{ route('trainers.all') }}" class="btn btn-sm btn-outline-secondary">All trainers</a>
          </div>

          <div class="card-subtitle text-muted">
            <div class="me-2">
              <small class="text-muted d-block mb-1">Email</small>
              <h6 class="mb-0">{{ $trainer->user->email }}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Phone</small>
              <h6 class="mb-0">{{ $trainer->phone ?: '—' }}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Specialties</small>
              <h6 class="mb-0">{{ $trainer->specialties ?: '—' }}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Started on</small>
              <h6 class="mb-0">{{ $trainer->started_on?->format('M d, Y') ?? '—' }}</h6>
            </div>
            @if($trainer->bio)
              <hr>
              <div class="me-2">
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
        <div class="table-responsive text-nowrap">
          <table class="table table-hover table-sm">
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
                <td>
                  @can('view', $assignment->client)
                    <a href="{{ route('clients.show', ['client' => $assignment->client_id]) }}">{{ $assignment->client->name }}</a>
                  @else
                    {{ $assignment->client->name }}
                  @endcan
                  @unless($assignment->client->isActive())
                    <span class="badge {{ $assignment->client->status->badgeClass() }} ms-1">{{ $assignment->client->status->label() }}</span>
                  @endunless
                </td>
                <td>{{ $assignment->client->telephone }}</td>
                <td>{{ $assignment->started_on->format('M d, Y') }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="text-center text-muted py-4">
                  No clients assigned. Assign clients from their profile.
                </td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Training groups <span class="badge bg-label-primary ms-1">{{ $groups->count() }}</span></h5>
        <div class="table-responsive text-nowrap">
          <table class="table table-hover table-sm">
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
                <td>
                  @can('view', $row->group)
                    <a href="{{ route('training-groups.show', ['group' => $row->training_group_id]) }}">{{ $row->group->name }}</a>
                  @else
                    {{ $row->group->name }}
                  @endcan
                  @unless($row->group->is_active)<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
                </td>
                <td>{{ $row->group->current_members_count }}{{ $row->group->capacity ? ' / '.$row->group->capacity : '' }}</td>
                <td>{{ $row->started_on->format('M d, Y') }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="text-center text-muted py-4">Not leading any training group.</td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Past assignments</h5>
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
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
              <tr>
                <td colspan="4" class="text-center text-muted py-4">No past assignments.</td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
        {{ $past->links() }}
      </div>
    </div>
  </div>
</div>
