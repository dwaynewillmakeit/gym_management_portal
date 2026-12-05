{{--
  Add / edit one exercise with per-set targets (routine builder and plan workouts, C43, R34).
  Expects $modalId, $title, $submit (action), and from the component: $form
  (RoutineExerciseForm), $selected (chosen Exercise or null), $choiceGroups, addSet(), removeSet().
--}}
@php use App\Models\RoutineExercise; @endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" style="display: none;" aria-modal="true"
     role="dialog" wire:ignore.self>
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ $title }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form wire:submit="{{ $submit }}">
        <div class="modal-body">
          <div class="mb-3">
            <label for="{{ $modalId }}-exercise" class="form-label">Exercise</label>
            {{-- Searchable (C95). --}}
            <x-searchable-select id="{{ $modalId }}-exercise" model="form.exercise_id" live grouped
                                 :options="collect($choiceGroups)->map(fn ($exercises) => collect($exercises)->mapWithKeys(fn ($e) => [$e->id => $e->name.($e->is_active ? '' : ' (inactive)')])->all())->all()"
                                 placeholder="Search the exercise catalogue…" :invalid="$errors->has('form.exercise_id')"/>
            @error('form.exercise_id') <span class="text-danger">{{ $message }}</span> @enderror
          </div>

          <span class="form-label d-block">Sets</span>
          @if($selected)
            @php
              $columns = array_filter([
                'reps' => $selected->tracks_reps ? ['Reps', 'number', '1', 'e.g. 10'] : null,
                'weight' => $selected->tracks_weight ? ['Weight (lb)', 'number', '0.01', 'e.g. 95'] : null,
                'duration' => $selected->tracks_duration ? ['Duration (min : sec)', null, null, null] : null, // two boxes (C107)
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
                        @if($key === 'duration')
                          @include('livewire.partials.duration-input', ['model' => "form.sets.$i", 'setLabel' => 'Set '.($i + 1)])
                        @else
                          <input type="{{ $type }}" class="form-control form-control-sm" wire:model="form.sets.{{ $i }}.{{ $key }}"
                                 @if($step) step="{{ $step }}" min="0" @endif placeholder="{{ $placeholder }}"
                                 aria-label="Set {{ $i + 1 }} {{ strtolower($label) }}">
                          @error("form.sets.$i.$key") <span class="text-danger small">{{ $message }}</span> @enderror
                        @endif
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
              <label for="{{ $modalId }}-rest" class="form-label">Rest between sets (s, optional)</label>
              <input type="number" id="{{ $modalId }}-rest" class="form-control" wire:model="form.rest_seconds" min="0"
                     max="{{ RoutineExercise::REST_MAX }}" step="1" placeholder="e.g. 60">
              @error('form.rest_seconds') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="col-md-8 mb-2">
              <label for="{{ $modalId }}-notes" class="form-label">Notes (optional)</label>
              <input type="text" id="{{ $modalId }}-notes" class="form-control" wire:model="form.notes"
                     maxlength="{{ RoutineExercise::NOTES_MAX }}" placeholder="e.g. Slow on the way down">
              @error('form.notes') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="{{ $submit }}">
            <span wire:loading wire:target="{{ $submit }}" class="spinner-border spinner-border-sm me-1"></span>
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
