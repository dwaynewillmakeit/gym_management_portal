@php use App\Models\WorkoutLog; use App\Models\WorkoutLogExercise; @endphp
<div>
  <form wire:submit="save">
    <div class="card mb-4">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <h5 class="mb-1">{{ $logId ? 'Edit Workout Log' : 'Log Workout' }}</h5>
          <small class="text-muted">
            <a href="{{ route('clients.show', ['client' => $client->id]) }}">{{ $client->name }}</a>
            @if($workout) · {{ $workout->plan?->name }} › {{ $workout->name }} @endif
            @if($session) · Session {{ $session->session_date->format('D, M d, Y') }} {{ $session->timeRange() }}{{ $session->trainer?->user ? ' with '.$session->trainer->user->name : '' }} @endif
          </small>
        </div>
        <div class="text-nowrap">
          <a href="{{ $log ? route('workout-logs.show', ['log' => $log->id]) : route('clients.show', ['client' => $client->id]) }}"
             class="btn btn-sm btn-outline-secondary">Cancel</a>
          <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save">Save log</button>
        </div>
      </div>
      <div class="card-body">
        @error('session') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="log-date" class="form-label">Date</label>
            @if($dateFixed)
              <input type="text" id="log-date" class="form-control" value="{{ \Carbon\Carbon::parse($performedOn)->format('M d, Y') }}" readonly>
              <small class="text-muted">From the session.</small>
            @else
              <input type="date" id="log-date" class="form-control" wire:model="performedOn" max="{{ $today }}" min="2000-01-01">
              @error('performedOn') <span class="text-danger">{{ $message }}</span> @enderror
            @endif
          </div>
          <div class="col-md-4 mb-3">
            <label for="log-name" class="form-label">Workout name</label>
            <input type="text" id="log-name" class="form-control" wire:model="name" maxlength="{{ WorkoutLog::NAME_MAX }}">
            @error('name') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="col-md-5 mb-3">
            <label for="log-notes" class="form-label">Notes (optional)</label>
            <textarea id="log-notes" class="form-control" rows="1" wire:model="notes" maxlength="{{ WorkoutLog::NOTES_MAX }}"
                      placeholder="How it went, energy, pain…"></textarea>
            @error('notes') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        </div>
      </div>
    </div>

    @error('rows') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

    @foreach($rows as $i => $row)
      @php
        $exercise = $exercises->get($row['exercise_id']);
        $tracked = array_filter($columns, fn ($flag) => $exercise?->{$flag}, ARRAY_FILTER_USE_KEY);
        $inputs = [
          'tracks_reps' => ['reps', 'number', '1'],
          'tracks_weight' => ['weight', 'number', '0.01'],
          'tracks_duration' => ['duration', 'text', null],
          'tracks_distance' => ['distance', 'number', '1'],
        ];
        $hasTargets = collect($row['targets'])->flatten()->filter(fn ($v) => $v !== null)->isNotEmpty();
      @endphp
      <div class="card mb-4" wire:key="log-exercise-{{ $i }}-{{ $row['exercise_id'] }}">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
          <div>
            <h6 class="mb-0">{{ $loop->iteration }}. {{ $exercise?->name }}</h6>
            <small class="text-muted">{{ $exercise?->category?->name }}{{ $row['plan_exercise_id'] ? ' · from the plan' : ' · added' }}</small>
          </div>
          <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeExercise({{ $i }})"
                  wire:confirm="Remove {{ $exercise?->name }} from this log?">Remove</button>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm mb-2">
              <thead>
              <tr>
                <th style="width: 4rem">Set</th>
                @foreach($tracked as $flag => [$column, $targetColumn, $label])
                  <th>{{ $label }}</th>
                @endforeach
                <th style="width: 3rem"></th>
              </tr>
              </thead>
              <tbody>
              @foreach($entries[$i]['sets'] ?? [] as $j => $set)
                @php $target = $row['targets'][$j] ?? []; @endphp
                <tr wire:key="log-set-{{ $i }}-{{ $j }}">
                  <td class="align-middle">{{ $j + 1 }}</td>
                  @foreach($tracked as $flag => [$column, $targetColumn, $label])
                    @php [$key, $type, $step] = $inputs[$flag]; @endphp
                    <td>
                      <input type="{{ $type }}" class="form-control form-control-sm" wire:model="entries.{{ $i }}.sets.{{ $j }}.{{ $key }}"
                             @if($step) step="{{ $step }}" min="0" @endif @if($key === 'duration') placeholder="s or m:ss" @endif
                             aria-label="Set {{ $j + 1 }} {{ strtolower($label) }}">
                      @if($hasTargets)
                        <small class="text-muted">Target {{ WorkoutLogExercise::display($targetColumn, $target[$targetColumn] ?? null) }}</small>
                      @endif
                      @error("entries.$i.sets.$j.$key") <span class="text-danger small d-block">{{ $message }}</span> @enderror
                    </td>
                  @endforeach
                  <td class="align-middle">
                    @if(count($entries[$i]['sets'] ?? []) > 1)
                      <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Remove set" aria-label="Remove set {{ $j + 1 }}"
                              wire:click="removeSet({{ $i }}, {{ $j }})">
                        <span class="tf-icons bx bx-x"></span>
                      </button>
                    @endif
                  </td>
                </tr>
                @error("entries.$i.sets.$j")
                  <tr><td></td><td colspan="{{ count($tracked) + 1 }}" class="pt-0"><span class="text-danger small">{{ $message }}</span></td></tr>
                @enderror
              @endforeach
              </tbody>
            </table>
          </div>
          @error("entries.$i.sets") <span class="text-danger d-block">{{ $message }}</span> @enderror
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if(count($entries[$i]['sets'] ?? []) < WorkoutLogExercise::MAX_SETS)
              <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="addSet({{ $i }})">
                <span class="tf-icons bx bx-plus"></span> Add set
              </button>
            @endif
            <div class="flex-grow-1" style="max-width: 28rem">
              <input type="text" class="form-control form-control-sm" wire:model="entries.{{ $i }}.notes"
                     maxlength="{{ WorkoutLogExercise::NOTES_MAX }}" placeholder="Exercise notes (optional)" aria-label="{{ $exercise?->name }} notes">
              @error("entries.$i.notes") <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
          </div>
        </div>
      </div>
    @endforeach

    <div class="card mb-4">
      <div class="card-body">
        <label for="add-exercise" class="form-label">Add an exercise</label>
        <div class="d-flex gap-2" style="max-width: 36rem">
          <select id="add-exercise" class="form-select" wire:model="addExerciseId">
            <option value="">Choose…</option>
            @foreach($choiceGroups as $category => $choices)
              <optgroup label="{{ $category }}">
                @foreach($choices as $choice)
                  <option value="{{ $choice->id }}">{{ $choice->name }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
          <button type="button" class="btn btn-secondary text-nowrap" wire:click="addExercise" wire:loading.attr="disabled" wire:target="addExercise">
            <span class="tf-icons bx bx-plus"></span> Add
          </button>
        </div>
        @error('addExerciseId') <span class="text-danger">{{ $message }}</span> @enderror
        @if($rows === [])
          <p class="text-muted mb-0 mt-2">No exercises yet. Add what the client did.</p>
        @endif
      </div>
    </div>

    <div class="text-end mb-4">
      <a href="{{ $log ? route('workout-logs.show', ['log' => $log->id]) : route('clients.show', ['client' => $client->id]) }}"
         class="btn btn-outline-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">Save log</button>
    </div>
  </form>
</div>
