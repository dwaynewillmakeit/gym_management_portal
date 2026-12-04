@php use App\Models\TrainingPlan; use App\Support\Duration; @endphp
<div>
  <div class="row">
    {{-- Plan details --}}
    <div class="col-lg-4">
      {{-- Plan summary (redesign C96) --}}
      <div class="card mb-4">
        <div class="card-header border-bottom">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <h5 class="mb-1">{{ $plan->name }}</h5>
            <span class="badge {{ match($status) { TrainingPlan::STATUS_CURRENT => 'bg-label-success', TrainingPlan::STATUS_UPCOMING => 'bg-label-info', default => 'bg-label-secondary' } }}">{{ $status }}</span>
          </div>
          <small class="text-muted">
            Created {{ $plan->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $plan->creator ? ' by '.$plan->creator->name : '' }}
          </small>
          @if($plan->isGroupPlan())
            <span class="badge bg-label-primary ms-1">Group plan</span>
          @endif
        </div>
        <div class="card-body pt-4">
          <dl class="mb-0">
            <dt class="small text-muted fw-normal">{{ $plan->isGroupPlan() ? 'Training group' : 'Client' }}</dt>
            <dd class="mb-3 fw-semibold">
              @if($canViewTarget)
                <a href="{{ $plan->isGroupPlan() ? route('training-groups.show', ['group' => $plan->training_group_id]) : route('clients.show', ['client' => $plan->client_id]) }}">{{ $plan->targetName() }}</a>
              @else
                {{ $plan->targetName() }}
              @endif
            </dd>
            <dt class="small text-muted fw-normal">Dates</dt>
            <dd class="mb-3">{{ $plan->starts_on->format('M d, Y') }} – {{ $plan->ends_on?->format('M d, Y') ?? 'no end date' }}</dd>
            <dt class="small text-muted fw-normal">Coach notes</dt>
            <dd class="mb-0 text-body" style="white-space: pre-line">{{ $plan->notes ?: '—' }}</dd>
          </dl>
        </div>
        @if($canEdit)
          <div class="card-footer border-top d-flex flex-wrap gap-2 pt-3">
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPlanModal"
                    wire:click="openDetailsModal"><i class="bx bx-edit-alt me-1"></i> Edit details</button>
            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deletePlan"
                    wire:confirm="Delete the plan {{ $plan->name }}? Use this for plans created by mistake; to stop a plan, set its end date instead.">
              Delete
            </button>
          </div>
        @endif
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
          <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#workoutModal"
                  wire:click="openWorkoutModal">
            <span class="tf-icons bx bx-plus"></span> Add Workout
          </button>
        @endif
      </div>

      @forelse($workouts as $workout)
        {{-- C96: first workout open, the others collapsed; the state survives Livewire updates (wire:key). --}}
        <div class="card mb-4" wire:key="workout-{{ $workout->id }}" x-data="{ open: @js($loop->first) }">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2" :class="{ 'border-bottom': open }">
            <div style="min-width: 0">
              <h6 class="mb-0">{{ $loop->iteration }}. {{ $workout->name }}</h6>
              <small class="text-muted">
                {{ $workout->sourceRoutine ? 'Copied from '.$workout->sourceRoutine->name.' · ' : '' }}{{ $workout->exercises->count() }} {{ \Illuminate\Support\Str::plural('exercise', $workout->exercises->count()) }}
              </small>
            </div>
            <div class="d-flex align-items-center gap-1 text-nowrap">
              @if($canLog)
                <a href="{{ $plan->isGroupPlan()
                      ? route('workout-logs.group-create', ['group' => $plan->training_group_id, 'workout' => $workout->id])
                      : route('workout-logs.create', ['client' => $plan->client_id, 'workout' => $workout->id]) }}"
                   class="btn btn-sm btn-primary" title="{{ $plan->isGroupPlan() ? 'Record what each member did' : 'Record what the client did' }}">
                  <i class="bx bx-edit me-1"></i> Log
                </a>
              @endif
              @if($canEdit)
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#planExerciseModal"
                        wire:click="openExerciseModal({{ $workout->id }})">
                  <i class="bx bx-plus"></i><span class="d-none d-sm-inline ms-1">Exercise</span>
                </button>
                <div class="dropdown">
                  <button type="button" class="btn btn-icon btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false"
                          title="More actions" aria-label="More actions for {{ $workout->name }}">
                    <i class="bx bx-dots-vertical-rounded"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item" wire:click="moveWorkout({{ $workout->id }}, -1)" @disabled($loop->first)><i class="bx bx-chevron-up me-2"></i>Move up</button></li>
                    <li><button type="button" class="dropdown-item" wire:click="moveWorkout({{ $workout->id }}, 1)" @disabled($loop->last)><i class="bx bx-chevron-down me-2"></i>Move down</button></li>
                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#workoutModal"
                                wire:click="openWorkoutModal({{ $workout->id }})"><i class="bx bx-rename me-2"></i>Rename</button></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><button type="button" class="dropdown-item text-danger" wire:click="removeWorkout({{ $workout->id }})"
                                wire:confirm="Remove the workout {{ $workout->name }} from this plan?"><i class="bx bx-trash me-2"></i>Remove</button></li>
                  </ul>
                </div>
              @endif
              <button type="button" class="btn btn-icon btn-sm btn-text-secondary" x-on:click="open = ! open"
                      :title="open ? 'Collapse' : 'Expand'" :aria-expanded="open" aria-label="Show or hide the exercises of {{ $workout->name }}">
                <i class="bx" :class="open ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
              </button>
            </div>
          </div>
          <div class="card-body pt-3" x-show="open" wire:ignore.self @unless($loop->first) style="display: none" @endunless>
            {{-- Phones: compact list (C96); tablet and desktop: the table below. --}}
            <ul class="list-group list-group-flush d-md-none">
              @forelse($workout->exercises as $row)
                <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2" wire:key="plan-exercise-m-{{ $row->id }}">
                  <div style="min-width: 0">
                    <span class="fw-semibold d-block">{{ $loop->iteration }}. {{ $row->exercise->name }}
                      @unless($row->exercise->is_active)<span class="badge bg-label-secondary">Inactive</span>@endunless
                    </span>
                    <small class="text-muted d-block">{{ $row->targetSummary() }}{{ $row->rest_seconds === null ? '' : ' · rest '.Duration::format($row->rest_seconds) }}</small>
                    @if($row->notes)<small class="d-block text-body" style="white-space: pre-line">{{ $row->notes }}</small>@endif
                  </div>
                  @if($canEdit)
                    <div class="dropdown flex-shrink-0">
                      <button type="button" class="btn btn-icon btn-sm btn-text-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $row->exercise->name }}">
                        <i class="bx bx-dots-vertical-rounded"></i>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#planExerciseModal"
                                    wire:click="openExerciseModal({{ $workout->id }}, {{ $row->id }})"><i class="bx bx-edit-alt me-2"></i>Edit</button></li>
                        <li><button type="button" class="dropdown-item" wire:click="moveExercise({{ $workout->id }}, {{ $row->id }}, -1)" @disabled($loop->first)><i class="bx bx-chevron-up me-2"></i>Move up</button></li>
                        <li><button type="button" class="dropdown-item" wire:click="moveExercise({{ $workout->id }}, {{ $row->id }}, 1)" @disabled($loop->last)><i class="bx bx-chevron-down me-2"></i>Move down</button></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item text-danger" wire:click="removeExercise({{ $workout->id }}, {{ $row->id }})"
                                    wire:confirm="Remove {{ $row->exercise->name }} from {{ $workout->name }}?"><i class="bx bx-trash me-2"></i>Remove</button></li>
                      </ul>
                    </div>
                  @endif
                </li>
              @empty
                <li class="list-group-item px-0 text-muted">No exercises in this workout yet.</li>
              @endforelse
            </ul>
            <div class="table-responsive d-none d-md-block">
              <table class="table table-sm mb-0">
                <thead>
                <tr>
                  <th style="width: 2rem">#</th>
                  <th>Exercise</th>
                  <th>Targets</th>
                  <th>Rest</th>
                  @if($canEdit)
                    <th class="text-end">Actions</th>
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
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#planExerciseModal"
                                wire:click="openExerciseModal({{ $workout->id }}, {{ $row->id }})">Edit</button>
                        <button type="button" class="btn btn-icon btn-sm btn-outline-danger" title="Remove" aria-label="Remove {{ $row->exercise->name }}"
                                wire:click="removeExercise({{ $workout->id }}, {{ $row->id }})"
                                wire:confirm="Remove {{ $row->exercise->name }} from {{ $workout->name }}?"><span class="tf-icons bx bx-trash"></span></button>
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
                  <x-searchable-select id="workout-routine" model="workoutRoutineId" live placeholder="Empty workout"
                                       :options="['' => 'Empty workout'] + $routines->mapWithKeys(fn ($routine) => [$routine->id => $routine->name.' ('.$routine->exercises_count.' '.($routine->exercises_count === 1 ? 'exercise' : 'exercises').')'.($routine->owner_id !== auth()->id() ? ' — '.$routine->owner->name : '')])->all()"/>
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
