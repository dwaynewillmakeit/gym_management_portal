@php use App\Support\Progress\AssessmentProgress; use App\Support\Duration; @endphp
<div>
  @include('livewire.progress.partials.assets')

  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
      <div>
        <h5 class="mb-1">Progress: {{ $client->name }}</h5>
        <small class="text-muted">
          {{ $periodLabel }}{{ $start ? ' ('.$start->format('M d, Y').' – today)' : '' }}
          · Printed {{ \App\Support\BusinessDate::today()->format('M d, Y') }}
        </small>
      </div>
      <div class="d-flex flex-wrap gap-2 d-print-none">
        <select class="form-select form-select-sm w-auto" wire:model.live="range" aria-label="Period">
          @foreach($periods as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
          <span class="tf-icons bx bx-printer"></span> Print
        </button>
        <a href="{{ route('clients.progress.pdf', ['client' => $client->id, 'range' => $range]) }}" class="btn btn-sm btn-outline-secondary">
          <span class="tf-icons bx bxs-file-pdf"></span> PDF
        </a>
        @if($canEmail)
          @livewire('communication.compose', ['client' => $client, 'type' => 'progress', 'range' => $range, 'label' => 'Email report'], key('compose-progress-' . $client->id . '-' . $range))
        @endif
        <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-secondary">Back to client</a>
      </div>
    </div>
  </div>

  @if($canAssessments)
    <div class="card mb-4 progress-section">
      <h5 class="card-header">Body assessments <span class="badge bg-label-primary ms-1">{{ $assessmentCount }}</span></h5>
      <div class="card-body">
        @if($summary === [])
          <p class="text-muted mb-0">No assessments in this period.</p>
        @else
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
              <tr><th>Measurement</th><th>First</th><th>Latest</th><th>Change</th></tr>
              </thead>
              <tbody>
              @foreach($summary as $key => $row)
                <tr wire:key="metric-{{ $key }}">
                  <td>{{ \App\Support\Assessments\Metrics::labelWithUnit($key) }}</td>
                  <td>{{ AssessmentProgress::display($row['first']) }} <small class="text-muted d-block text-nowrap">{{ $row['first_on']->format('M d, Y') }}</small></td>
                  <td>{{ AssessmentProgress::display($row['latest']) }} <small class="text-muted d-block text-nowrap">{{ $row['latest_on']->format('M d, Y') }}</small></td>
                  <td class="fw-semibold">{{ $row['change'] === null ? '–' : AssessmentProgress::display($row['change'], true) }}</td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2 mt-3 d-print-none">
            <label for="metric" class="form-label mb-0">Chart</label>
            <select id="metric" class="form-select form-select-sm w-auto" wire:model.live="metric">
              @foreach(array_keys($summary) as $key)
                <option value="{{ $key }}">{{ $metrics[$key]['label'] }}</option>
              @endforeach
            </select>
          </div>
          @if($assessmentChart)
            @include('livewire.progress.partials.chart', ['options' => $assessmentChart, 'key' => 'assessment-'.$metric.'-'.$range])
          @else
            <p class="text-muted small mt-2 mb-0">The chart needs at least two {{ strtolower($metrics[$metric]['label'] ?? '') }} values in this period.</p>
          @endif
        @endif
      </div>
    </div>
  @endif

  @if($canWorkouts)
    <div class="card mb-4 progress-section">
      <h5 class="card-header">Workouts</h5>
      <div class="card-body">
        <div class="row mb-3">
          <div class="col-sm-4 mb-2">
            <small class="text-muted d-block">Workouts logged</small>
            <span class="fs-5 fw-semibold">{{ $workoutCount }}</span>
          </div>
          <div class="col-sm-4 mb-2">
            <small class="text-muted d-block">Last workout</small>
            <span class="fs-5 fw-semibold">{{ $lastWorkout ? \Carbon\Carbon::parse($lastWorkout)->format('M d, Y') : '–' }}</span>
          </div>
        </div>

        @if($exerciseChoices->isEmpty())
          <p class="text-muted mb-0">No workouts logged in this period.</p>
        @else
          <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <label for="exercise" class="form-label mb-0">Exercise</label>
            <x-searchable-select id="exercise" class="d-print-none" style="min-width: 16rem" model="exercise" live size="sm"
                                 :options="$exerciseChoices->mapWithKeys(fn ($c) => [$c->exercise->id => $c->exercise->name.' ('.$c->workouts.')'])->all()"
                                 placeholder="Choose an exercise…"/>
            <span class="d-none d-print-inline fw-semibold">{{ $selectedExercise->name }}</span>
          </div>

          @if($exerciseChart)
            @include('livewire.progress.partials.chart', ['options' => $exerciseChart, 'key' => 'exercise-'.$exercise.'-'.$range])
          @endif

          @php $e = $selectedExercise; @endphp
          <div class="table-responsive mt-2">
            <table class="table table-sm">
              <thead>
              <tr>
                <th>Date</th>
                <th>Sets</th>
                @if($e->tracks_weight)<th>Heaviest (lb)</th>@endif
                @if($e->tracks_reps)<th>Most reps</th>@endif
                @if($e->tracks_reps && $e->tracks_weight)<th>Volume (lb)</th>@endif
                @if($e->tracks_duration)<th>Longest duration</th>@endif
                @if($e->tracks_distance)<th>Longest distance (m)</th>@endif
                <th>Targets met</th>
                <th class="d-print-none"></th>
              </tr>
              </thead>
              <tbody>
              @foreach(array_reverse($rows) as $row)
                <tr wire:key="exercise-row-{{ $row['log_id'] }}">
                  <td>{{ $row['date']->format('M d, Y') }}</td>
                  <td>{{ $row['sets'] }}</td>
                  @if($e->tracks_weight)<td>{{ AssessmentProgress::display($row['best_weight']) }}</td>@endif
                  @if($e->tracks_reps)<td>{{ $row['best_reps'] ?? '–' }}</td>@endif
                  @if($e->tracks_reps && $e->tracks_weight)<td>{{ $row['volume'] === null ? '–' : number_format((float) $row['volume'], 0) }}</td>@endif
                  @if($e->tracks_duration)<td>{{ $row['best_duration'] === null ? '–' : Duration::format($row['best_duration']) }}</td>@endif
                  @if($e->tracks_distance)<td>{{ $row['best_distance'] === null ? '–' : number_format($row['best_distance']) }}</td>@endif
                  <td>
                    @if($row['targets_set'] === 0)
                      <span class="text-muted">No targets</span>
                    @else
                      <span class="badge {{ $row['targets_met'] === $row['targets_set'] ? 'bg-label-success' : 'bg-label-warning' }}">{{ $row['targets_met'] }} of {{ $row['targets_set'] }}</span>
                    @endif
                  </td>
                  <td class="text-end d-print-none"><a href="{{ route('workout-logs.show', ['log' => $row['log_id']]) }}">View log</a></td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  @endif
</div>
