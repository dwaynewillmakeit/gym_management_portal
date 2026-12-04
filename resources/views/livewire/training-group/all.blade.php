<div>
  {{-- Training groups list (Stitch part 4): status pills with counts, capacity bars, cards on phones. --}}
  <div class="card">
    <div class="card-header border-bottom">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <h5 class="mb-1">{{ $onlyLed ? 'My Training Groups' : 'Training Groups' }}</h5>
          <p class="text-muted small mb-0">
            {{ $onlyLed ? 'Showing the active groups you currently lead.' : 'Group classes, their trainers, member capacity and group workout logs.' }}
          </p>
        </div>
        @if($canManage)
          <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                  data-bs-target="#addEditGroupModal" wire:click="openAddEditModal">
            <span class="tf-icons bx bx-plus"></span> Add Group
          </button>
        @endif
      </div>

      <div class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-search"></i></span>
            <input type="text" class="form-control" placeholder="Search groups" aria-label="Search groups"
                   wire:model.live.debounce.500ms="search">
          </div>
        </div>
        @if($statusCounts)
          <div class="col-md-7">
            <ul class="nav nav-pills flex-nowrap overflow-auto justify-content-md-end" aria-label="Filter by status">
              @foreach([
                ['active', 'Active', $statusCounts['active']],
                ['', 'All', $statusCounts['active'] + $statusCounts['inactive']],
                ['inactive', 'Inactive', $statusCounts['inactive']],
              ] as [$value, $label, $count])
                <li class="nav-item">
                  <button type="button" class="nav-link text-nowrap px-2 px-sm-3 {{ $statusFilter === $value ? 'active' : '' }}"
                          wire:click="$set('statusFilter', '{{ $value }}')" @if($statusFilter === $value) aria-current="true" @endif>
                    {{ $label }} <span class="badge rounded-pill {{ $statusFilter === $value ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $count }}</span>
                  </button>
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    </div>

    @php
      $emptyText = $onlyLed
        ? ($search !== '' ? 'No groups match your search.' : "You don't lead any active groups yet.")
        : ($search !== '' || $statusFilter !== 'active' ? 'No groups match your filters.' : 'No active training groups yet.');
      $trainerNames = fn ($group) => $group->currentTrainers->map(fn ($t) => $t->trainer->user->name)->sort()->join(', ');
    @endphp

    {{-- Desktop / tablet: table --}}
    <div class="table-responsive text-nowrap d-none d-md-block">
      <table class="table table-hover mb-0">
        <thead>
        <tr>
          <th>Group</th>
          <th>Trainers</th>
          <th>Members</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody class="table-border-bottom-0">
        @forelse($groups as $group)
          <tr wire:key="group-{{ $group->id }}">
            <td class="text-wrap">
              <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="fw-semibold">{{ $group->name }}</a>
              @if($group->description)
                <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($group->description, 80) }}</small>
              @endif
            </td>
            <td class="text-wrap">{{ $trainerNames($group) ?: '—' }}</td>
            <td style="min-width: 7rem;">
              @include('livewire.training-group.partials.capacity', ['count' => $group->current_members_count])
            </td>
            <td>
              <span class="badge {{ $group->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span>
            </td>
            <td class="text-end">
              @include('livewire.training-group.partials.row-actions')
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="text-center text-muted py-4">{{ $emptyText }}</td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    {{-- Phones: one card per group --}}
    <ul class="list-group list-group-flush d-md-none">
      @forelse($groups as $group)
        <li class="list-group-item" wire:key="group-card-{{ $group->id }}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="fw-semibold">{{ $group->name }}</a>
              <small class="text-muted d-block">
                {{ $group->description ? \Illuminate\Support\Str::limit($group->description, 40) : '' }}{{ $group->description && $trainerNames($group) ? ' · ' : '' }}{{ $trainerNames($group) }}
              </small>
            </div>
            <span class="badge {{ $group->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span>
          </div>
          <div class="my-2">
            @include('livewire.training-group.partials.capacity', ['count' => $group->current_members_count])
          </div>
          <div class="d-flex flex-wrap gap-2">
            @include('livewire.training-group.partials.row-actions')
          </div>
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
      @endforelse
    </ul>

    {{ $groups->links() }}
  </div>

  @if($canManage)
    @include('livewire.training-group.partials.group-modal')
  @endif
</div>
