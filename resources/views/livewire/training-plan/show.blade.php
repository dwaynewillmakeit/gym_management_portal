@php use App\Models\TrainingPlan; use App\Support\Duration; @endphp
<div>
  <div class="row">
    {{-- Plan details --}}
    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-body">
          <h5 class="card-title mb-1">{{ $plan->name }}</h5>
          <span class="badge {{ match($status) { TrainingPlan::STATUS_CURRENT => 'bg-label-success', TrainingPlan::STATUS_UPCOMING => 'bg-label-info', default => 'bg-label-secondary' } }} mb-3">{{ $status }}</span>
          @if($plan->isGroupPlan())
            <span class="badge bg-label-primary mb-3">Group plan</span>
          @endif
          <div class="card-subtitle text-muted">
            <small class="text-muted d-block mb-1">{{ $plan->isGroupPlan() ? 'Training group' : 'Client' }}</small>
            <h6 class="mb-0">
              @if($canViewTarget)
                <a href="{{ $plan->isGroupPlan() ? route('training-groups.show', ['group' => $plan->training_group_id]) : route('clients.show', ['client' => $plan->client_id]) }}">{{ $plan->targetName() }}</a>
              @else
                {{ $plan->targetName() }}
              @endif
            </h6>
            <hr>
            <small class="text-muted d-block mb-1">Dates</small>
            <h6 class="mb-0">{{ $plan->starts_on->format('M d, Y') }} – {{ $plan->ends_on?->format('M d, Y') ?? 'no end date' }}</h6>
            @if($plan->notes)
              <hr>
              <small class="text-muted d-block mb-1">Notes</small>
              <p class="mb-0 text-body" style="white-space: pre-line">{{ $plan->notes }}</p>
            @endif
            <hr>
            <small class="text-muted">
              Created {{ $plan->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $plan->creator ? ' by '.$plan->creator->name : '' }}
            </small>
          </div>
          @if($canEdit)
            <div class="d-flex flex-wrap gap-2 mt-3">
              <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPlanModal"
                      wire:click="openDetailsModal">Edit details</button>
              <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deletePlan"
                      wire:confirm="Delete the plan {{ $plan->name }}? Use this for plans created by mistake; to stop a plan, set its end date instead.">
                Delete
              </button>
            </div>
          @endif
        </div>
      </div>
    </div>

    {{-- Sessions + workouts --}}
    <div class="col-lg-8">
      @can('viewForPlan', [App\Models\TrainingSession::class, $plan])
        @livewire('training-session.plan-sessions', ['plan' => $plan], key('plan-sessions-'.$plan->id))
      @endcan

      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Workouts <span class="badge bg-label-primary ms-1">{{ $workouts->count() }}</span></h5>
        @if($canEdit && $workouts->count() < TrainingPlan::MAX_WORKOUTS)
          <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#workoutModal"
                  wire:click="openWorkoutModal">
            <span class="tf-icons bx bx-plus"></span> Add Workout
          </button>
        @endif
      </div>

      @forelse($workouts as $workout)
        <div class="card mb-4" wire:key="workout-{{ $workout->id }}">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h6 class="mb-0">{{ $loop->iteration }}. {{ $workout->name }}</h6>
              @if($workout->sourceRoutine)
                <small class="text-muted">Copied from {{ $workout->sourceRoutine->name }}</small>
              @endif
            </div>
            <div class="text-nowrap">
              @if($canLog)
                <a href="{{ $plan->isGroupPlan()
                      ? route('workout-logs.group-create', ['group' => $plan->training_group_id, 'workout' => $workout->id])
                      : route('workout-logs.create', ['client' => $plan->client_id, 'workout' => $workout->id]) }}"
                   class="btn btn-sm btn-primary" title="{{ $plan->isGroupPlan() ? 'Record what each member did' : 'Record what the client did' }}">
                  <span class="tf-icons bx bx-edit"></span> Log
                </a>
              @endif
            @if($canEdit)
                <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move workout up" aria-label="Move workout up"
                        wire:click="moveWorkout({{ $workout->id }}, -1)" @disabled($loop->first)>
                  <span class="tf-icons bx bx-chevron-up"></span>
                </button>
                <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move workout down" aria-label="Move workout down"
                        wire:click="moveWorkout({{ $workout->id }}, 1)" @disabled($loop->last)>
                  <span class="tf-icons bx bx-chevron-down"></span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#workoutModal"
                        wire:click="openWorkoutModal({{ $workout->id }})">Rename</button>
                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeWorkout({{ $workout->id }})"
                        wire:confirm="Remove the workout {{ $workout->name }} from this plan?">Remove</button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#planExerciseModal"
                        wire:click="openExerciseModal({{ $workout->id }})">
                  <span class="tf-icons bx bx-plus"></span> Exercise
                </button>
            @endif
            </div>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-sm mb-0">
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
                @forelse($workout->exercises as $row)
                  <tr wire:key="plan-exercise-{{ $row->id }}">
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
                      @if($row->notes)
                        <small class="d-block text-body" style="white-space: pre-line">{{ $row->notes }}</small>
                      @endif
                    </td>
                    <td>{{ $row->targetSummary() }}</td>
                    <td class="text-nowrap">{{ $row->rest_seconds === null ? '—' : Duration::format($row->rest_seconds) }}</td>
                    @if($canEdit)
                      <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move up" aria-label="Move up"
                                wire:click="moveExercise({{ $workout->id }}, {{ $row->id }}, -1)" @disabled($loop->first)>
                          <span class="tf-icons bx bx-chevron-up"></span>
                        </button>
                        <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" title="Move down" aria-label="Move down"
                                wire:click="moveExercise({{ $workout->id }}, {{ $row->id }}, 1)" @disabled($loop->last)>
                          <span class="tf-icons bx bx-chevron-down"></span>
                        </button>
                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#planExerciseModal"
                                wire:click="openExerciseModal({{ $workout->id }}, {{ $row->id }})">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeExercise({{ $workout->id }}, {{ $row->id }})"
                                wire:confirm="Remove {{ $row->exercise->name }} from {{ $workout->name }}?">Remove</button>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ $canEdit ? 5 : 4 }}" class="text-center text-muted py-3">No exercises in this workout yet.</td>
                  </tr>
                @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @empty
        <div class="card mb-4">
          <div class="card-body text-center text-muted py-4">
            No workouts yet.{{ $canEdit ? ' Use Add Workout to copy one of your routines into this plan.' : '' }}
          </div>
        </div>
      @endforelse
    </div>
  </div>

  @if($canEdit)
    {{-- Edit plan details --}}
    <div class="modal fade" id="editPlanModal" tabindex="-1" style="display: none;" aria-modal="true" role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Edit Training Plan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="saveDetails">
            <div class="modal-body">
              @include('livewire.training-plan.partials.plan-fields', ['model' => 'details', 'prefix' => 'edit-plan'])
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveDetails">Save</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Add / rename workout --}}
    <div class="modal fade" id="workoutModal" tabindex="-1" style="display: none;" aria-modal="true" role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ $renamingWorkoutId ? 'Rename Workout' : 'Add Workout' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="saveWorkout">
            <div class="modal-body">
              @unless($renamingWorkoutId)
                <div class="mb-3">
                  <label for="workout-routine" class="form-label">Copy from routine</label>
                  <select id="workout-routine" class="form-select" wire:model.live="workoutRoutineId">
                    <option value="">Empty workout</option>
                    @foreach($routines as $routine)
                      <option value="{{ $routine->id }}">{{ $routine->name }} ({{ $routine->exercises_count }} {{ $routine->exercises_count === 1 ? 'exercise' : 'exercises' }}){{ $routine->owner_id !== auth()->id() ? ' — '.$routine->owner->name : '' }}</option>
                    @endforeach
                  </select>
                  @error('workoutRoutineId') <span class="text-danger">{{ $message }}</span> @enderror
                  <small class="text-muted d-block">The routine's exercises and sets are copied. Later changes to the routine don't change this plan.</small>
                </div>
              @endunless
              <div class="mb-2">
                <label for="workout-name" class="form-label">Workout name</label>
                <input type="text" id="workout-name" class="form-control" wire:model="workoutName"
                       maxlength="{{ App\Livewire\TrainingPlan\Show::WORKOUT_NAME_MAX }}" placeholder="e.g. Day A – Lower body">
                @error('workoutName') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveWorkout">Save</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    @include('livewire.partials.exercise-sets-modal', ['modalId' => 'planExerciseModal', 'title' => $planExerciseId ? 'Edit Exercise' : 'Add Exercise', 'submit' => 'saveExercise'])
  @endif
</div>
