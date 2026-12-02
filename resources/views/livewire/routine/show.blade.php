@php use App\Models\RoutineExercise; use App\Support\Duration; @endphp
<div>
  <div class="row">
    {{-- Routine details --}}
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <h5 class="card-title mb-1">{{ $routine->name }}</h5>
              @if($routine->is_active)
                <span class="badge bg-label-success mb-3">Active</span>
              @else
                <span class="badge bg-label-secondary mb-3">Inactive</span>
              @endif
            </div>
            <a href="{{ route('routines.all') }}" class="btn btn-sm btn-outline-secondary">All routines</a>
          </div>
          @unless($canEdit)
            <div class="alert alert-secondary py-2 small">This routine is inactive. Reactivate it to change it.</div>
          @endunless
          <div class="card-subtitle text-muted">
            <small class="text-muted d-block mb-1">Owner</small>
            <h6 class="mb-0">{{ $routine->owner->name }}</h6>
            @if($routine->description)
              <hr>
              <small class="text-muted d-block mb-1">Description</small>
              <p class="mb-0 text-body" style="white-space: pre-line">{{ $routine->description }}</p>
            @endif
            <hr>
            <small class="text-muted">
              Last changed {{ $routine->updated_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}
            </small>
          </div>
          <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editRoutineModal"
                    wire:click="openDetailsModal">Edit details</button>
            @if($routine->is_active)
              <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive(false)"
                      wire:confirm="Deactivate {{ $routine->name }}? It is kept, but can't be changed until reactivated.">
                Deactivate
              </button>
            @else
              <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive(true)">Activate</button>
            @endif
          </div>
        </div>
      </div>
    </div>

    {{-- Exercises --}}
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Exercises</h5>
          @if($canEdit)
            <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#routineExerciseModal"
                    wire:click="openExerciseModal">
              <span class="tf-icons bx bx-plus"></span> Add Exercise
            </button>
          @endif
        </div>
        <div class="card-body">
          @error('routine') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
              <tr>
                <th style="width: 2rem">#</th>
                <th>Exercise</th>
                <th>Targets</th>
                <th>Rest</th>
                @if($canEdit)
                  <th class="text-end">Action Buttons</th>
                @endif
              </tr>
              </thead>
              <tbody class="table-border-bottom-0">
              @forelse($rows as $row)
                <tr wire:key="routine-exercise-{{ $row->id }}">
                  <td>{{ $loop->iteration }}</td>
                  <td>
                    @if($canViewExercises)
                      <a href="{{ route('exercises.show', ['exercise' => $row->exercise_id]) }}" class="fw-semibold">{{ $row->exercise->name }}</a>
                    @else
                      <span class="fw-semibold">{{ $row->exercise->name }}</span>
                    @endif
                    @unless($row->exercise->is_active)
                      <span class="badge bg-label-secondary">Inactive exercise</span>
                    @endunless
                    <small class="text-muted d-block">{{ $row->exercise->category?->name }}</small>
                    @if($row->notes)
                      <small class="d-block text-body" style="white-space: pre-line">{{ $row->notes }}</small>
                    @endif
                  </td>
                  <td>{{ $row->targetSummary() }}</td>
                  <td class="text-nowrap">{{ $row->rest_seconds === null ? 'â€”' : Duration::format($row->rest_seconds) }}</td>
                  @if($canEdit)
                    <td class="text-end text-nowrap">
                      <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move up" aria-label="Move up"
                              wire:click="moveExercise({{ $row->id }}, -1)" @disabled($loop->first)>
                        <span class="tf-icons bx bx-chevron-up"></span>
                      </button>
                      <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move down" aria-label="Move down"
                              wire:click="moveExercise({{ $row->id }}, 1)" @disabled($loop->last)>
                        <span class="tf-icons bx bx-chevron-down"></span>
                      </button>
                      <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#routineExerciseModal"
                              wire:click="openExerciseModal({{ $row->id }})">Edit</button>
                      <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeExercise({{ $row->id }})"
                              wire:confirm="Remove {{ $row->exercise->name }} from this routine?">Remove</button>
                    </td>
                  @endif
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted py-4">
                    No exercises yet.{{ $canEdit ? ' Use Add Exercise to build the routine.' : '' }}
                  </td>
                </tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  @include('livewire.routine.partials.details-modal', ['modalId' => 'editRoutineModal', 'title' => 'Edit Routine', 'model' => 'details', 'submit' => 'saveDetails'])

  @if($canEdit)
    @include('livewire.partials.exercise-sets-modal', ['modalId' => 'routineExerciseModal', 'title' => $routineExerciseId ? 'Edit Exercise' : 'Add Exercise', 'submit' => 'saveExercise'])
  @endif
</div>
