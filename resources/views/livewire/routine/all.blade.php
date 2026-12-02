<div>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">{{ $viewAll ? 'Workout Routines' : 'My Routines' }}</h5>
      <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal"
              data-bs-target="#addRoutineModal" wire:click="openAddModal">
        <span class="tf-icons bx bx-plus"></span> New Routine
      </button>
    </div>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-5">
          <input type="text" class="form-control" placeholder="Search routines" aria-label="Search routines"
                 wire:model.live.debounce.500ms="search">
        </div>
        @if($viewAll)
          <div class="col-md-4 col-6">
            <select class="form-select" wire:model.live="ownerFilter" aria-label="Filter by owner">
              <option value="">All owners</option>
              @foreach($owners as $owner)
                <option value="{{ $owner->id }}">{{ $owner->name }}</option>
              @endforeach
            </select>
          </div>
        @endif
        <div class="col-md-3 col-6">
          <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="all">All</option>
          </select>
        </div>
      </div>
      @if($filtered)
        <div class="mb-3">
          <button type="button" class="btn btn-sm btn-text-secondary p-0" wire:click="clearFilters">Clear filters</button>
        </div>
      @endif

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Routine</th>
            @if($viewAll)
              <th>Owner</th>
            @endif
            <th>Exercises</th>
            <th>Status</th>
            <th>Last changed</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($routines as $routine)
            <tr wire:key="routine-{{ $routine->id }}">
              <td><a href="{{ route('routines.show', ['routine' => $routine->id]) }}">{{ $routine->name }}</a></td>
              @if($viewAll)
                <td>{{ $routine->owner->name }}</td>
              @endif
              <td>{{ $routine->exercises_count }}</td>
              <td>
                @if($routine->is_active)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>{{ $routine->updated_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}</td>
              <td>
                <a href="{{ route('routines.show', ['routine' => $routine->id]) }}" class="btn btn-icon btn-sm btn-primary" title="Open routine">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $viewAll ? 6 : 5 }}" class="text-center text-muted py-4">
                {{ $filtered ? 'No routines match your filters.' : 'No routines yet. Create one to start adding exercises.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $routines->links() }}
  </div>

  @include('livewire.routine.partials.details-modal', ['modalId' => 'addRoutineModal', 'title' => 'New Routine', 'model' => 'form', 'submit' => 'save'])
</div>
