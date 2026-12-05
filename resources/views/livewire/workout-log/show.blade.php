@php use App\Models\WorkoutLogExercise; @endphp
@php
  // Short units for the phone set lines (labels carry them on the desktop table).
  $units = ['reps' => ' reps', 'weight' => ' lb', 'distance_m' => ' m'];
@endphp
<div>
  {{-- Header card with a back link to the client (Stitch part 8). --}}
  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
      <div class="d-flex align-items-start gap-3" style="min-width: 0">
        <a href="{{ route('clients.show', ['client' => $log->client_id]) }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="Back to {{ $log->client?->name }}" aria-label="Back to the client">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div style="min-width: 0">
        <h4 class="mb-1">{{ $log->name }}</h4>
        <span class="badge bg-label-primary mb-2">{{ $log->performed_on->format('D, M d, Y') }}</span>
        <small class="text-muted d-block">
          <a href="{{ route('clients.show', ['client' => $log->client_id]) }}">{{ $log->client?->name }}</a>
          @if($group = $log->plan?->group)
            · Group @can('view', $group)<a href="{{ route('training-groups.show', ['group' => $group->id]) }}">{{ $group->name }}</a>@else{{ $group->name }}@endcan
          @endif
          @if($log->workout)
            · @if($log->plan && ! $log->plan->trashed() && auth()->user()->can('view', $log->plan))<a href="{{ route('training-plans.show', ['plan' => $log->training_plan_id]) }}">{{ $log->plan->name }}</a>@else{{ $log->plan?->name }}@endif
            › {{ $log->workout->name }}
          @endif
          @if($log->session)
            · Session {{ $log->session->timeRange() }}{{ $log->session->trainer?->user ? ' with '.$log->session->trainer->user->name : '' }}
            <span class="badge bg-label-success ms-1">Completed</span>
          @endif
        </small>
        </div>
      </div>
      @if($canManage)
        <div class="d-flex gap-2">
          <a href="{{ route('workout-logs.edit', ['log' => $log->id]) }}" class="btn btn-sm btn-primary"><span class="tf-icons bx bx-edit-alt me-1"></span>Edit</a>
          <button type="button" class="btn btn-sm btn-outline-danger" wire:click="deleteLog"
                  wire:confirm="Delete this workout log?{{ $reschedulesSession ? ' The session will be scheduled again.' : '' }}">Delete</button>
        </div>
      @endif
    </div>
    <div class="card-body">
      @if($log->notes)
        <p class="mb-2" style="white-space: pre-line">{{ $log->notes }}</p>
      @endif
      <small class="text-muted">
        Logged by {{ $log->creator?->name ?? 'unknown' }} on {{ $log->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }}
        @if($log->updater && $log->updated_at->ne($log->created_at))
          · updated by {{ $log->updater->name }} on {{ $log->updated_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }}
        @endif
      </small>
    </div>
  </div>

  @foreach($log->exercises as $row)
    @php
      $tracked = array_filter($columns, fn ($flag) => $row->exercise?->{$flag}, ARRAY_FILTER_USE_KEY);
      $hasTargets = $row->sets->contains(fn ($s) => collect($tracked)->contains(fn ($c) => $s->{$c[1]} !== null));
      // Done column only when the tick was recorded (C93; null for older and group logs, R60).
      $hasDone = $row->sets->contains(fn ($s) => $s->is_completed !== null);
    @endphp
    <div class="card mb-4" wire:key="log-row-{{ $row->id }}">
      <div class="card-header">
        <h6 class="mb-0">{{ $loop->iteration }}. {{ $row->exercise?->name }}</h6>
        <small class="text-muted">{{ $row->exercise?->category?->name }}{{ $row->training_plan_exercise_id ? '' : ' · added (not in the plan)' }}</small>
      </div>
      {{-- Phones: one line per set, actual values first, target underneath. --}}
      <ul class="list-group list-group-flush d-md-none">
        @foreach($row->sets as $set)
          @php
            $actual = collect($tracked)->map(fn ($c) => $set->{$c[0]} === null ? null : WorkoutLogExercise::display($c[0], $set->{$c[0]}) . ($units[$c[0]] ?? ''))->filter()->implode(' · ');
            $targetText = collect($tracked)->map(fn ($c) => $set->{$c[1]} === null ? null : WorkoutLogExercise::display($c[1], $set->{$c[1]}) . ($units[$c[0]] ?? ''))->filter()->implode(' · ');
          @endphp
          <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <span>
              <small class="text-muted d-block">Set {{ $set->set_number }}</small>
              <span class="fw-semibold">{{ $actual ?: '–' }}</span>
              @if($targetText !== '')<small class="text-muted d-block">Target {{ $targetText }}</small>@endif
            </span>
            @if($hasDone && $set->is_completed)
              <i class="bx bx-check-circle text-success" title="Done"></i><span class="visually-hidden">Done</span>
            @endif
          </li>
        @endforeach
      </ul>
      <div class="table-responsive text-nowrap d-none d-md-block">
        <table class="table table-sm">
          <thead>
          <tr>
            <th>Set</th>
            @foreach($tracked as [$column, $targetColumn, $label])
              @if($hasTargets)<th class="text-muted">Target {{ strtolower($label) }}</th>@endif
              <th>{{ $label }}</th>
            @endforeach
            @if($hasDone)<th>Done</th>@endif
          </tr>
          </thead>
          <tbody>
          @foreach($row->sets as $set)
            <tr>
              <td>{{ $set->set_number }}</td>
              @foreach($tracked as [$column, $targetColumn, $label])
                @if($hasTargets)<td class="text-muted">{{ WorkoutLogExercise::display($targetColumn, $set->{$targetColumn}) }}</td>@endif
                <td class="fw-semibold">{{ WorkoutLogExercise::display($column, $set->{$column}) }}</td>
              @endforeach
              @if($hasDone)
                <td>
                  @if($set->is_completed)
                    <i class="bx bx-check-circle text-success" title="Done"></i><span class="visually-hidden">Done</span>
                  @else
                    <span class="text-muted" title="Not ticked">–</span>
                  @endif
                </td>
              @endif
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      @if($row->notes)
        <div class="card-body pt-2"><small class="text-muted">{{ $row->notes }}</small></div>
      @endif
    </div>
  @endforeach
</div>
