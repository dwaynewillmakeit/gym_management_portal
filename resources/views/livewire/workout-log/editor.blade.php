@php use App\Models\TrainingPlanExercise; use App\Models\WorkoutLog; use App\Models\WorkoutLogExercise; @endphp
<div>
  {{-- Two columns on desktop (redesign C93): session details left, exercises right. --}}
  <form wire:submit="save">
    @php
      $cancelUrl = $log ? route('workout-logs.show', ['log' => $log->id]) : route('clients.show', ['client' => $client->id]);
    @endphp
    {{-- Header card with a back link (Stitch part 8). --}}
    <div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-start gap-3" style="min-width: 0">
        <a href="{{ $cancelUrl }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="Back" aria-label="Back">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div style="min-width: 0">
        <h4 class="mb-0">{{ $logId ? 'Edit Workout Log' : 'Log Workout' }}</h4>
        <small class="text-muted">
          <a href="{{ route('clients.show', ['client' => $client->id]) }}">{{ $client->name }}</a>
          @if($workout) · {{ $workout->plan?->name }} › {{ $workout->name }} @endif
          @if($session) · Session {{ $session->session_date->format('D, M d, Y') }} {{ $session->timeRange() }}{{ $session->trainer?->user ? ' with '.$session->trainer->user->name : '' }} @endif
        </small>
        </div>
      </div>
      <div class="d-flex gap-2">
        <a href="{{ $cancelUrl }}" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block">Cancel</a>
        <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save">
          <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="save"></span>
          <i class="bx bx-check me-1" wire:loading.remove wire:target="save"></i> Save Log
        </button>
      </div>
    </div>
    </div>

    @error('session') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
    @error('rows') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

    <div class="row g-4">
      {{-- Session details --}}
      <div class="col-lg-4">
        <div class="card">
          <div class="card-header border-bottom">
            <h5 class="mb-1">Session Details</h5>
            <small class="text-muted">
              {{ $templates ? 'Load a plan workout or routine, or log a blank workout.' : 'Date, name and notes for this workout.' }}
            </small>
          </div>
          <div class="card-body pt-4">
            @if($templates)
              <div class="mb-3">
                <label class="form-label" for="log-template">Load template (optional)</label>
                {{-- C94: replaces the exercises below; confirm when some are already entered. --}}
                <x-searchable-select id="log-template" model="template" :options="$templates" grouped
                                     placeholder="Choose a plan workout or routine…"
                                     x-on:picked="if ($wire.rows.length && ! confirm('Replace the exercises on this page with the chosen template?')) { value = $wire.template; return; } $wire.loadTemplate($event.detail.value)"/>
                @error('template') <span class="text-danger small">{{ $message }}</span> @enderror
                <div class="text-muted small mt-1" wire:loading wire:target="loadTemplate">Loading…</div>
              </div>
            @endif

            <div class="mb-3">
              <label for="log-date" class="form-label">Date</label>
              @if($dateFixed)
                <input type="text" id="log-date" class="form-control" value="{{ \Carbon\Carbon::parse($performedOn)->format('M d, Y') }}" readonly>
                <small class="text-muted">From the session.</small>
              @else
                <input type="date" id="log-date" class="form-control @error('performedOn') is-invalid @enderror" wire:model="performedOn" max="{{ $today }}" min="2000-01-01">
                @error('performedOn') <span class="text-danger small">{{ $message }}</span> @enderror
              @endif
            </div>
            <div class="mb-3">
              <label for="log-name" class="form-label">Workout name</label>
              <input type="text" id="log-name" class="form-control @error('name') is-invalid @enderror" wire:model="name" maxlength="{{ WorkoutLog::NAME_MAX }}" placeholder="e.g. Upper body strength">
              @error('name') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div>
              <label for="log-notes" class="form-label">Session notes (optional)</label>
              <textarea id="log-notes" class="form-control" rows="3" wire:model="notes" maxlength="{{ WorkoutLog::NOTES_MAX }}"
                        placeholder="How it went, energy, pain…"></textarea>
              @error('notes') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
          </div>
        </div>
      </div>

      {{-- Exercises --}}
      <div class="col-lg-8">
        <div class="card mb-4">
          <div class="card-body">
            <label for="add-exercise" class="form-label">Add an exercise</label>
            <div class="d-flex gap-2">
              <x-searchable-select id="add-exercise" class="flex-grow-1" style="min-width: 0" model="addExerciseId" grouped
                                   :options="collect($choiceGroups)->map(fn ($choices) => collect($choices)->pluck('name', 'id')->all())->all()"
                                   placeholder="Search the exercise catalogue…" :invalid="$errors->has('addExerciseId')"/>
              <button type="button" class="btn btn-primary text-nowrap" wire:click="addExercise" wire:loading.attr="disabled" wire:target="addExercise">
                <i class="bx bx-plus me-1"></i> Add
              </button>
            </div>
            @error('addExerciseId') <span class="text-danger small">{{ $message }}</span> @enderror
            @if($rows === [])
              <p class="text-muted mb-0 mt-2">No exercises yet. {{ $templates ? 'Load a template or add' : 'Add' }} what the client did.</p>
            @endif
          </div>
        </div>

        @foreach($rows as $i => $row)
          @php
            $exercise = $exercises->get($row['exercise_id']);
            $tracked = array_filter($columns, fn ($flag) => $exercise?->{$flag}, ARRAY_FILTER_USE_KEY);
            $inputs = [
              'tracks_reps' => ['reps', 'number', '1'],
              'tracks_weight' => ['weight', 'number', '0.01'],
              'tracks_duration' => ['duration', null, null], // min / sec boxes (C107)
              'tracks_distance' => ['distance', 'number', '1'],
            ];
            $hasTargets = collect($row['targets'])->flatten()->filter(fn ($v) => $v !== null)->isNotEmpty();
            $source = $row['plan_exercise_id'] ? 'from the plan' : ($hasTargets ? 'from the routine' : 'added');
            $setCount = count($entries[$i]['sets'] ?? []);
          @endphp
          <div class="card mb-4" wire:key="log-exercise-{{ $i }}-{{ $row['exercise_id'] }}">
            <div class="card-header d-flex justify-content-between align-items-start gap-2">
              <div class="d-flex align-items-start gap-3" style="min-width: 0">
                <span class="avatar avatar-sm flex-shrink-0">
                  <span class="avatar-initial rounded bg-label-primary">{{ $loop->iteration }}</span>
                </span>
                <div style="min-width: 0">
                  <h6 class="mb-0">{{ $exercise?->name }}</h6>
                  <small class="text-muted">
                    @if($hasTargets)Target: {{ TrainingPlanExercise::summarizeTargets($exercise, collect($row['targets'])) }} · @endif{{ $exercise?->category?->name ? $exercise->category->name.' · ' : '' }}{{ $source }}
                  </small>
                </div>
              </div>
              <div class="d-flex gap-1 flex-shrink-0">
                @if($setCount < WorkoutLogExercise::MAX_SETS)
                  <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addSet({{ $i }})">
                    <i class="bx bx-plus"></i><span class="d-none d-sm-inline ms-1">Add Set</span>
                  </button>
                @endif
                <button type="button" class="btn btn-icon btn-sm btn-outline-danger" title="Remove exercise" aria-label="Remove {{ $exercise?->name }}"
                        wire:click="removeExercise({{ $i }})" wire:confirm="Remove {{ $exercise?->name }} from this log?">
                  <i class="bx bx-trash"></i>
                </button>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead>
                <tr>
                  <th class="ps-4" style="width: 3.5rem">Set</th>
                  @foreach($tracked as $flag => [$column, $targetColumn, $label])
                    <th>{{ $label }}</th>
                  @endforeach
                  <th class="text-center" style="width: 4rem">Done</th>
                  <th style="width: 2.5rem"></th>
                </tr>
                </thead>
                <tbody>
                @foreach($entries[$i]['sets'] ?? [] as $j => $set)
                  @php $target = $row['targets'][$j] ?? []; @endphp
                  <tr wire:key="log-set-{{ $i }}-{{ $j }}">
                    <td class="ps-4 align-middle fw-semibold">{{ $j + 1 }}</td>
                    @foreach($tracked as $flag => [$column, $targetColumn, $label])
                      @php [$key, $type, $step] = $inputs[$flag]; $targetValue = $target[$targetColumn] ?? null; @endphp
                      <td style="min-width: 5.5rem">
                        @if($flag === 'tracks_duration')
                          @include('livewire.partials.duration-input', ['model' => "entries.$i.sets.$j", 'setLabel' => 'Set '.($j + 1), 'target' => $targetValue])
                        @else
                          <input type="{{ $type }}" class="form-control form-control-sm @error("entries.$i.sets.$j.$key") is-invalid @enderror"
                                 wire:model="entries.{{ $i }}.sets.{{ $j }}.{{ $key }}"
                                 @if($step) step="{{ $step }}" min="0" @endif
                                 placeholder="{{ $targetValue !== null ? WorkoutLogExercise::display($targetColumn, $targetValue) : '' }}"
                                 aria-label="Set {{ $j + 1 }} {{ strtolower($label) }}">
                          @error("entries.$i.sets.$j.$key") <span class="text-danger small d-block">{{ $message }}</span> @enderror
                        @endif
                      </td>
                    @endforeach
                    <td class="text-center align-middle">
                      {{-- C93: saved with the set. --}}
                      <input type="checkbox" class="btn-check" id="done-{{ $i }}-{{ $j }}" autocomplete="off" wire:model="entries.{{ $i }}.sets.{{ $j }}.done">
                      <label class="btn btn-icon btn-sm btn-outline-success" for="done-{{ $i }}-{{ $j }}" title="Mark set {{ $j + 1 }} done">
                        <i class="bx bx-check"></i><span class="visually-hidden">Set {{ $j + 1 }} done</span>
                      </label>
                    </td>
                    <td class="align-middle">
                      @if($setCount > 1)
                        <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Remove set" aria-label="Remove set {{ $j + 1 }}"
                                wire:click="removeSet({{ $i }}, {{ $j }})">
                          <i class="bx bx-x"></i>
                        </button>
                      @endif
                    </td>
                  </tr>
                  @error("entries.$i.sets.$j")
                    <tr><td></td><td colspan="{{ count($tracked) + 2 }}" class="pt-0"><span class="text-danger small">{{ $message }}</span></td></tr>
                  @enderror
                @endforeach
                </tbody>
              </table>
            </div>
            <div class="card-body pt-3">
              @error("entries.$i.sets") <span class="text-danger small d-block mb-2">{{ $message }}</span> @enderror
              <input type="text" class="form-control form-control-sm" wire:model="entries.{{ $i }}.notes"
                     maxlength="{{ WorkoutLogExercise::NOTES_MAX }}" placeholder="Exercise notes (optional)" aria-label="{{ $exercise?->name }} notes">
              @error("entries.$i.notes") <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
          </div>
        @endforeach

        @if($rows !== [])
          <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
              <i class="bx bx-check me-1"></i> Save Log
            </button>
          </div>
        @endif
      </div>
    </div>
  </form>
</div>
