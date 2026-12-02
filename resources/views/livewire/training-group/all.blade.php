<div>
  <div class="card">
    <h5 class="card-header">{{ $onlyLed ? 'My Training Groups' : 'Training Groups' }}</h5>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-6">
          <input type="text" class="form-control" placeholder="Search groups" aria-label="Search groups"
                 wire:model.live.debounce.500ms="search">
        </div>
        @unless($onlyLed)
          <div class="col-md-3">
            <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
              <option value="active">Active groups</option>
              <option value="inactive">Inactive groups</option>
              <option value="">All groups</option>
            </select>
          </div>
        @endunless
        <div class="col-md-3 text-md-end ms-auto">
          @if($canManage)
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal"
                    data-bs-target="#addEditGroupModal" wire:click="openAddEditModal">
              <span class="tf-icons bx bx-plus"></span> Add Group
            </button>
          @endif
        </div>
      </div>
      @if($onlyLed)
        <p class="text-muted small mb-3">Showing the active groups you currently lead.</p>
      @endif

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Name</th>
            <th>Trainers</th>
            <th>Members</th>
            <th>Status</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($groups as $group)
            <tr wire:key="group-{{ $group->id }}">
              <td>
                <a href="{{ route('training-groups.show', ['group' => $group->id]) }}">{{ $group->name }}</a>
                @if($group->description)
                  <small class="text-muted d-block text-wrap">{{ \Illuminate\Support\Str::limit($group->description, 80) }}</small>
                @endif
              </td>
              <td class="text-wrap">
                {{ $group->currentTrainers->map(fn ($t) => $t->trainer->user->name)->sort()->join(', ') ?: '—' }}
              </td>
              <td>
                {{ $group->current_members_count }}{{ $group->capacity ? ' / '.$group->capacity : '' }}
                @if($group->isFull($group->current_members_count))
                  <span class="badge bg-label-warning ms-1">Full</span>
                @endif
              </td>
              <td>
                @if($group->is_active)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>
                <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="btn btn-icon btn-sm btn-primary" title="Open group">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @if($canManage)
                  <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                          data-bs-target="#addEditGroupModal" wire:click="openAddEditModal({{ $group->id }})">
                    Edit
                  </button>
                  @if($group->is_active)
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            wire:click="setActive({{ $group->id }}, false)"
                            wire:confirm="Deactivate {{ $group->name }}? Members and trainers are kept, but no one can be added and trainers no longer see its members until you reactivate it.">
                      Deactivate
                    </button>
                  @else
                    <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive({{ $group->id }}, true)">
                      Reactivate
                    </button>
                  @endif
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-muted py-4">
                @if($onlyLed)
                  {{ $search !== '' ? 'No groups match your search.' : "You don't lead any active groups yet." }}
                @else
                  {{ $search !== '' || $statusFilter !== 'active' ? 'No groups match your filters.' : 'No active training groups yet.' }}
                @endif
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $groups->links() }}
  </div>

  @if($canManage)
    @include('livewire.training-group.partials.group-modal')
  @endif
</div>
