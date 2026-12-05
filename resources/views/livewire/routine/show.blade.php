@php use App\Support\Duration; @endphp
<div>
  {{-- Header card: back link, name, status (Stitch part 8). --}}
  <div class="card mb-4">
    <div class="card-body d-flex align-items-center gap-3">
      <a href="{{ route('routines.all') }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="All routines" aria-label="Back to all routines">
        <span class="tf-icons bx bx-arrow-back"></span>
      </a>
      <div>
        <h4 class="mb-1">{{ $routine->name }}</h4>
        @if($routine->is_active)
          <span class="badge bg-label-success">Active</span>
        @else
          <span class="badge bg-label-secondary">Inactive</span>
        @endif
        <small class="ms-1 d-none d-sm-inline"><a href="{{ route('routines.all') }}" class="text-muted">All routines</a></small>
      </div>
    </div>
  </div>

  <div class="row">
    {{-- Routine details --}}
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-body">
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
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editRoutineModal"
                    wire:click="openDetailsModal">Edit details</button>
            @if($routine->is_active)
              <button type="button" class="btn btn-sm btn-outline-danger" wire:click="setActive(false)"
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

    {{-- Exercises: one card per exercise, one line per set (same layout as the workout log page). --}}
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Exercises <span class="badge bg-label-primary ms-1">{{ $rows->count() }}</span></h5>
          @if($canEdit)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#routineExerciseModal"
                    wire:click="openExerciseModal">
              <span class="tf-icons bx bx-plus"></span> Add Exercise
            </button>
          @endif
        </div>
        @error('routine') <div class="alert alert-danger py-2 mx-4">{{ $message }}</div> @enderror
        @if($rows->isEmpty())
          <div class="card-body text-center text-muted py-4">No exercises yet.{{ $canEdit ? ' Use Add Exercise to build the routine.' : '' }}</div>
        @endif
      </div>

      @foreach($rows as $row)
        <div class="card mb-4" wire:key="routine-exercise-{{ $row->id }}">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div style="min-width: 0">
              <h6 class="mb-0">{{ $loop->iteration }}. @include('livewire.routine.partials.exercise-name')</h6>
              <small class="text-muted">{{ collect([$row->exercise->category?->name, $row->rest_seconds === null ? null : 'Rest '.Duration::format($row->rest_seconds)])->filter()->implode(' · ') }}</small>
            </div>
            @if($canEdit)
              <div class="d-flex gap-2 flex-shrink-0">@include('livewire.routine.partials.exercise-actions')</div>
            @endif
          </div>

          @include('livewire.partials.set-targets')
          @if($row->notes)
            <div class="card-body pt-2"><small class="text-muted" style="white-space: pre-line">{{ $row->notes }}</small></div>
          @endif
        </div>
      @endforeach
    </div>
  </div>

  @include('livewire.routine.partials.details-modal', ['modalId' => 'editRoutineModal', 'title' => 'Edit Routine', 'model' => 'details', 'submit' => 'saveDetails'])

  @if($canEdit)
    @include('livewire.partials.exercise-sets-modal', ['modalId' => 'routineExerciseModal', 'title' => $routineExerciseId ? 'Edit Exercise' : 'Add Exercise', 'submit' => 'saveExercise'])
  @endif
</div>
