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
                  <td class="text-nowrap">{{ $row->rest_seconds === null ? '—' : Duration::format($row->rest_seconds) }}</td>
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
    {{-- Add / Edit routine exercise --}}
    <div class="modal fade" id="routineExerciseModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ $routineExerciseId ? 'Edit Exercise' : 'Add Exercise' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="saveExercise">
            <div class="modal-body">
              <div class="mb-3">
                <label for="routine-exercise-id" class="form-label">Exercise</label>
                <select id="routine-exercise-id" class="form-select" wire:model.live="form.exercise_id">
                  <option value="">Choose…</option>
                  @foreach($choiceGroups as $category => $exercises)
                    <optgroup label="{{ $category }}">
                      @foreach($exercises as $exercise)
                        <option value="{{ $exercise->id }}">{{ $exercise->name }}{{ $exercise->is_active ? '' : ' (inactive)' }}</option>
                      @endforeach
                    </optgroup>
                  @endforeach
                </select>
                @error('form.exercise_id') <span class="text-danger">{{ $message }}</span> @enderror
              </div>

              <span class="form-label d-block">Sets</span>
              @if($selected)
                @php
                  $columns = array_filter([
                    'reps' => $selected->tracks_reps ? ['Reps', 'number', '1', 'e.g. 10'] : null,
                    'weight' => $selected->tracks_weight ? ['Weight (lb)', 'number', '0.01', 'e.g. 95'] : null,
                    'duration' => $selected->tracks_duration ? ['Duration', 'text', null, 's or m:ss'] : null,
                    'distance' => $selected->tracks_distance ? ['Distance (m)', 'number', '1', 'e.g. 400'] : null,
                  ]);
                @endphp
                <div class="table-responsive">
                  <table class="table table-sm mb-2">
                    <thead>
                    <tr>
                      <th style="width: 4rem">Set</th>
                      @foreach($columns as [$label])
                        <th>{{ $label }}</th>
                      @endforeach
                      <th style="width: 3rem"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($form->sets as $i => $set)
                      <tr wire:key="set-row-{{ $i }}">
                        <td class="align-middle">{{ $i + 1 }}</td>
                        @foreach($columns as $key => [$label, $type, $step, $placeholder])
                          <td>
                            <input type="{{ $type }}" class="form-control form-control-sm" wire:model="form.sets.{{ $i }}.{{ $key }}"
                                   @if($step) step="{{ $step }}" min="0" @endif placeholder="{{ $placeholder }}"
                                   aria-label="Set {{ $i + 1 }} {{ strtolower($label) }}">
                            @error("form.sets.$i.$key") <span class="text-danger small">{{ $message }}</span> @enderror
                          </td>
                        @endforeach
                        <td class="align-middle">
                          @if(count($form->sets) > 1)
                            <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Remove set" aria-label="Remove set {{ $i + 1 }}"
                                    wire:click="removeSet({{ $i }})">
                              <span class="tf-icons bx bx-x"></span>
                            </button>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                    </tbody>
                  </table>
                </div>
                @error('form.sets') <span class="text-danger d-block">{{ $message }}</span> @enderror
                @if(count($form->sets) < RoutineExercise::MAX_SETS)
                  <button type="button" class="btn btn-sm btn-outline-secondary mb-1" wire:click="addSet">
                    <span class="tf-icons bx bx-plus"></span> Add set
                  </button>
                @endif
                <small class="text-muted d-block mb-3">A new set copies the last one. Leave a target blank to let the client choose.</small>
              @else
                <p class="text-muted small mb-3">Choose an exercise to enter its sets.</p>
              @endif

              <div class="row">
                <div class="col-md-4 mb-3">
                  <label for="routine-exercise-rest" class="form-label">Rest between sets (s, optional)</label>
                  <input type="number" id="routine-exercise-rest" class="form-control" wire:model="form.rest_seconds" min="0"
                         max="{{ RoutineExercise::REST_MAX }}" step="1" placeholder="e.g. 60">
                  @error('form.rest_seconds') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-8 mb-2">
                  <label for="routine-exercise-notes" class="form-label">Notes (optional)</label>
                  <input type="text" id="routine-exercise-notes" class="form-control" wire:model="form.notes"
                         maxlength="{{ RoutineExercise::NOTES_MAX }}" placeholder="e.g. Slow on the way down">
                  @error('form.notes') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveExercise">
                <span wire:loading wire:target="saveExercise" class="spinner-border spinner-border-sm me-1"></span>
                Save
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
