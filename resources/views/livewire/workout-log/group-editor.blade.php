@php use App\Models\WorkoutLog; use App\Models\WorkoutLogExercise; @endphp
<div>
  <form wire:submit="save">
    <div class="card mb-4">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
          <h5 class="mb-1">Log Group Workout</h5>
          <small class="text-muted">
            <a href="{{ route('training-groups.show', ['group' => $group->id]) }}">{{ $group->name }}</a>
            @if($workout) · {{ $workout->plan?->name }} › {{ $workout->name }} @endif
            @if($session) · Session {{ $session->session_date->format('D, M d, Y') }} {{ $session->timeRange() }}{{ $session->trainer?->user ? ' with '.$session->trainer->user->name : '' }} @endif
          </small>
        </div>
        <div class="text-nowrap">
          <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
          @if($memberIds !== [])
            <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save">Save logs</button>
          @endif
        </div>
      </div>
      <div class="card-body">
        @error('session') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
        <div class="row">
          <div class="col-md-3 mb-3">
            <label for="log-date" class="form-label">Date</label>
            @if($sessionId)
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
        </div>

        <h6 class="mb-2">Who attended?</h6>
        @if($members->isEmpty() && $otherLogs->isEmpty())
          <p class="text-muted mb-0">This group has no current members.</p>
        @endif
        <div class="row">
          @foreach($members as $member)
            <div class="col-sm-6 col-lg-4 mb-2" wire:key="member-{{ $member->client->id }}">
              @if($member->log)
                <span class="bx bx-check-circle text-success"></span>
                {{ $member->client->name }}
                <a href="{{ route('workout-logs.show', ['log' => $member->log->id]) }}" class="small ms-1">Logged · view</a>
              @elseif($member->blocked)
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="present-{{ $member->client->id }}" disabled>
                  <label class="form-check-label text-muted" for="present-{{ $member->client->id }}">
                    {{ $member->client->name }} <small>({{ $member->blocked }})</small>
                  </label>
                </div>
              @else
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="present-{{ $member->client->id }}" wire:model.live="present.{{ $member->client->id }}">
                  <label class="form-check-label" for="present-{{ $member->client->id }}">{{ $member->client->name }}</label>
                </div>
              @endif
            </div>
          @endforeach
          @foreach($otherLogs as $other)
            <div class="col-sm-6 col-lg-4 mb-2" wire:key="other-log-{{ $other->id }}">
              <span class="bx bx-check-circle text-success"></span>
              {{ $other->client?->name }} <small class="text-muted">(former member)</small>
              <a href="{{ route('workout-logs.show', ['log' => $other->id]) }}" class="small ms-1">Logged · view</a>
            </div>
          @endforeach
        </div>
        @error('present') <span class="text-danger d-block">{{ $message }}</span> @enderror
        @if($memberIds === [] && $members->isNotEmpty())
          <p class="text-muted mb-0 mt-2">Everyone you can log already has a log for this workout.</p>
        @endif
      </div>
    </div>

    @error('rows') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

    @if($presentIds !== [])
      @php
        $memberHasErrors = fn ($id) => collect($errors->keys())->contains(fn ($k) => str_starts_with($k, "entries.$id.") || str_starts_with($k, "memberNotes.$id"));
        $active = $activeMemberId;
      @endphp
      <ul class="nav nav-pills flex-wrap gap-1 mb-3" role="tablist">
        @foreach($presentIds as $id)
          <li class="nav-item" wire:key="member-tab-{{ $id }}">
            <button type="button" class="nav-link {{ $id === $active ? 'active' : '' }}" role="tab" aria-selected="{{ $id === $active ? 'true' : 'false' }}"
                    wire:click="selectMember({{ $id }})">
              {{ $names[$id] ?? 'Member' }}
              @if($memberHasErrors($id))
                <span class="bx bx-error-circle {{ $id === $active ? '' : 'text-danger' }}" title="Has errors"></span>
              @endif
            </button>
          </li>
        @endforeach
      </ul>

      <div class="card mb-4">
        <div class="card-body">
          <label for="member-notes" class="form-label">Notes for {{ $names[$active] ?? 'this member' }} (optional)</label>
          <textarea id="member-notes" class="form-control" rows="1" wire:model="memberNotes.{{ $active }}" maxlength="{{ WorkoutLog::NOTES_MAX }}"
                    placeholder="How it went, energy, pain…" wire:key="member-notes-{{ $active }}"></textarea>
          @error("memberNotes.$active") <span class="text-danger">{{ $message }}</span> @enderror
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
          $rowTargets = $targets[$active][$i] ?? [];
          $hasTargets = collect($rowTargets)->flatten()->filter(fn ($v) => $v !== null)->isNotEmpty();
          $sets = $entries[$active][$i]['sets'] ?? [];
          $base = "entries.$active.$i";
        @endphp
        <div class="card mb-4" wire:key="group-exercise-{{ $active }}-{{ $i }}-{{ $row['exercise_id'] }}">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h6 class="mb-0">{{ $loop->iteration }}. {{ $exercise?->name }}</h6>
              <small class="text-muted">{{ $exercise?->category?->name }}{{ $row['plan_exercise_id'] ? ' · from the plan' : ' · added' }}</small>
            </div>
            <div class="text-nowrap">
              @if(count($presentIds) > 1)
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="copyToAll({{ $i }})"
                        wire:confirm="Copy {{ $names[$active] ?? 'this member' }}'s {{ $exercise?->name }} sets to everyone present?"
                        title="Copy these sets to every member present">
                  <span class="tf-icons bx bx-copy"></span> Copy to all present
                </button>
              @endif
              <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeExercise({{ $i }})"
                      wire:confirm="Remove {{ $exercise?->name }} for every member?">Remove</button>
            </div>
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
                @foreach($sets as $j => $set)
                  @php $target = $rowTargets[$j] ?? []; @endphp
                  <tr wire:key="group-set-{{ $active }}-{{ $i }}-{{ $j }}">
                    <td class="align-middle">{{ $j + 1 }}</td>
                    @foreach($tracked as $flag => [$column, $targetColumn, $label])
                      @php [$key, $type, $step] = $inputs[$flag]; @endphp
                      <td>
                        @if($flag === 'tracks_duration')
                          @include('livewire.partials.duration-input', ['model' => "$base.sets.$j", 'setLabel' => 'Set '.($j + 1)])
                        @else
                          <input type="{{ $type }}" class="form-control form-control-sm" wire:model="{{ $base }}.sets.{{ $j }}.{{ $key }}"
                                 @if($step) step="{{ $step }}" min="0" @endif
                                 aria-label="Set {{ $j + 1 }} {{ strtolower($label) }}">
                          @error("$base.sets.$j.$key") <span class="text-danger small d-block">{{ $message }}</span> @enderror
                        @endif
                        @if($hasTargets)
                          <small class="text-muted">Target {{ WorkoutLogExercise::display($targetColumn, $target[$targetColumn] ?? null) }}</small>
                        @endif
                      </td>
                    @endforeach
                    <td class="align-middle">
                      @if(count($sets) > 1)
                        <button type="button" class="btn btn-icon btn-sm btn-text-secondary" title="Remove set" aria-label="Remove set {{ $j + 1 }}"
                                wire:click="removeSet({{ $active }}, {{ $i }}, {{ $j }})">
                          <span class="tf-icons bx bx-x"></span>
                        </button>
                      @endif
                    </td>
                  </tr>
                  @error("$base.sets.$j")
                    <tr><td></td><td colspan="{{ count($tracked) + 1 }}" class="pt-0"><span class="text-danger small">{{ $message }}</span></td></tr>
                  @enderror
                @endforeach
                </tbody>
              </table>
            </div>
            @error("$base.sets") <span class="text-danger d-block">{{ $message }}</span> @enderror
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              @if(count($sets) < WorkoutLogExercise::MAX_SETS)
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="addSet({{ $active }}, {{ $i }})">
                  <span class="tf-icons bx bx-plus"></span> Add set
                </button>
              @endif
              <div class="flex-grow-1" style="max-width: 28rem">
                <input type="text" class="form-control form-control-sm" wire:model="{{ $base }}.notes"
                       maxlength="{{ WorkoutLogExercise::NOTES_MAX }}" placeholder="Exercise notes (optional)" aria-label="{{ $exercise?->name }} notes">
                @error("$base.notes") <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
            </div>
          </div>
        </div>
      @endforeach

      <div class="card mb-4">
        <div class="card-body">
          <label for="add-exercise" class="form-label">Add an exercise for everyone</label>
          <div class="d-flex gap-2" style="max-width: 36rem">
            <x-searchable-select id="add-exercise" class="flex-grow-1" style="min-width: 0" model="addExerciseId" grouped
                                 :options="collect($choiceGroups)->map(fn ($choices) => collect($choices)->pluck('name', 'id')->all())->all()"
                                 placeholder="Search the exercise catalogue…" :invalid="$errors->has('addExerciseId')"/>
            <button type="button" class="btn btn-secondary text-nowrap" wire:click="addExercise" wire:loading.attr="disabled" wire:target="addExercise">
              <span class="tf-icons bx bx-plus"></span> Add
            </button>
          </div>
          @error('addExerciseId') <span class="text-danger">{{ $message }}</span> @enderror
          @if($rows === [])
            <p class="text-muted mb-0 mt-2">No exercises yet. Add what the group did.</p>
          @endif
        </div>
      </div>

      <div class="text-end mb-4">
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
          Save logs for {{ count($presentIds) }} {{ count($presentIds) === 1 ? 'member' : 'members' }}
        </button>
      </div>
    @elseif($memberIds !== [])
      <p class="text-muted">Tick the members who attended to enter their sets.</p>
    @endif
  </form>
</div>
