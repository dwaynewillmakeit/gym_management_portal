@php
  use App\Support\Progress\AssessmentProgress;
  use App\Support\Assessments\Metrics;
  use App\Support\Duration;
  // "−10.7 lb", "−2.1%", "+0.3 in": unit after a change or value (BMI has none).
  $withUnit = fn (string $text, string $key) => $text === '–' ? $text : $text . (in_array(Metrics::ALL[$key]['unit'], ['', '%'], true) ? Metrics::ALL[$key]['unit'] : ' '.Metrics::ALL[$key]['unit']);
@endphp
<div>
  @include('livewire.progress.partials.assets')

  {{-- Header card with a back link to the client (Stitch part 9); controls are not printed. --}}
  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
      <div class="d-flex align-items-start gap-3" style="min-width: 0">
        <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0 d-print-none" title="Back to {{ $client->name }}" aria-label="Back to the client">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div style="min-width: 0">
          <h4 class="mb-1">Progress: {{ $client->name }}</h4>
          <small class="text-muted">
            {{ $periodLabel }}<span class="d-none d-sm-inline d-print-inline">{{ $start ? ' ('.$start->format('M d, Y').' – today)' : '' }}</span>
            <span class="d-none d-sm-inline d-print-inline">· Printed {{ \App\Support\BusinessDate::today()->format('M d, Y') }}</span>
          </small>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2 d-print-none">
        <select class="form-select form-select-sm w-auto" wire:model.live="range" aria-label="Period">
          @foreach($periods as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
        <button type="button" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block" onclick="window.print()">
          <span class="tf-icons bx bx-printer"></span> Print
        </button>
        <a href="{{ route('clients.progress.pdf', ['client' => $client->id, 'range' => $range]) }}" class="btn btn-sm btn-outline-secondary">
          <span class="tf-icons bx bxs-file-pdf"></span> PDF
        </a>
        @if($canEmail)
          @livewire('communication.compose', ['client' => $client, 'type' => 'progress', 'range' => $range, 'label' => 'Email report'], key('compose-progress-' . $client->id . '-' . $range))
        @endif
      </div>
    </div>

    {{-- Phones: the headline figures first. --}}
    @php
      $tiles = [];
      if ($canAssessments) {
        foreach (['weight', 'body_fat'] as $key) {
          if (($summary[$key]['change'] ?? null) !== null) {
            $tiles[] = [Metrics::ALL[$key]['label'], $withUnit(AssessmentProgress::display($summary[$key]['change'], true), $key)];
          }
        }
      }
      if ($canWorkouts) {
        $tiles[] = ['Workouts', (string) $workoutCount];
      }
    @endphp
    @if($tiles)
      <div class="card-body border-top pt-3 d-md-none d-print-none">
        <div class="row g-2">
          @foreach($tiles as [$label, $value])
            <div class="col-4">
              <div class="border rounded p-2 h-100">
                <small class="text-muted d-block">{{ $label }}</small>
                <span class="fw-semibold">{{ $value }}</span>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endif
  </div>

  @if($canAssessments)
    <div class="card mb-4 progress-section">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h5 class="mb-0">Body assessments <span class="badge bg-label-primary ms-1">{{ $assessmentCount }}</span></h5>
          @if($summary !== [])
            <small class="text-muted d-md-none">{{ collect($summary)->min('first_on')->format('M d') }} → {{ collect($summary)->max('latest_on')->format('M d') }}</small>
          @endif
        </div>
        @if($summary !== [])
          <div class="d-flex align-items-center gap-2 d-print-none">
            <label for="metric" class="form-label mb-0">Chart</label>
            <select id="metric" class="form-select form-select-sm w-auto" wire:model.live="metric">
              @foreach(array_keys($summary) as $key)
                <option value="{{ $key }}">{{ Metrics::labelWithUnit($key) }}</option>
              @endforeach
            </select>
          </div>
        @endif
      </div>
      @if($summary === [])
        <div class="card-body"><p class="text-muted mb-0">No assessments in this period.</p></div>
      @else
        {{-- Phones: one line per measurement (not printed; the table prints). --}}
        <ul class="list-group list-group-flush d-md-none d-print-none">
          @foreach($summary as $key => $row)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="metric-m-{{ $key }}">
              <span>
                <span class="d-block">{{ Metrics::labelWithUnit($key) }}</span>
                <small class="text-muted">
                  @if($row['change'] === null)
                    {{ AssessmentProgress::display($row['latest']) }} (one value)
                  @else
                    {{ AssessmentProgress::display($row['first']) }} → {{ AssessmentProgress::display($row['latest']) }}
                  @endif
                </small>
              </span>
              @if($row['change'] !== null)
                <span class="badge bg-label-primary">{{ AssessmentProgress::display($row['change'], true) }}</span>
              @endif
            </li>
          @endforeach
        </ul>
        <div class="table-responsive d-none d-md-block d-print-block">
          <table class="table table-sm">
            <thead>
            <tr><th>Measurement</th><th>First</th><th>Latest</th><th>Change</th></tr>
            </thead>
            <tbody>
            @foreach($summary as $key => $row)
              <tr wire:key="metric-{{ $key }}">
                <td>{{ Metrics::labelWithUnit($key) }}</td>
                <td>{{ AssessmentProgress::display($row['first']) }} <small class="text-muted d-block text-nowrap">{{ $row['first_on']->format('M d, Y') }}</small></td>
                <td>{{ AssessmentProgress::display($row['latest']) }} <small class="text-muted d-block text-nowrap">{{ $row['latest_on']->format('M d, Y') }}</small></td>
                <td>
                  @if($row['change'] === null)
                    <span class="text-muted">–</span>
                  @else
                    <span class="badge bg-label-primary">{{ AssessmentProgress::display($row['change'], true) }}</span>
                  @endif
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>

        <div class="card-body border-top pt-3">
          @php $m = $summary[$metric] ?? null; @endphp
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <small class="text-muted text-uppercase">{{ Metrics::labelWithUnit($metric) }} trend</small>
            @if($m && $m['change'] !== null)
              <small class="fw-semibold">{{ $withUnit(AssessmentProgress::display($m['first']), $metric) }} → {{ $withUnit(AssessmentProgress::display($m['latest']), $metric) }}</small>
            @endif
          </div>
          @if($assessmentChart)
            @include('livewire.progress.partials.chart', ['options' => $assessmentChart, 'key' => 'assessment-'.$metric.'-'.$range])
          @else
            <p class="text-muted small mt-2 mb-0">The chart needs at least two {{ strtolower($metrics[$metric]['label'] ?? '') }} values in this period.</p>
          @endif
        </div>
      @endif
    </div>
  @endif

  @if($canWorkouts)
    <div class="card mb-4 progress-section">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h5 class="mb-0">Workouts</h5>
          <small class="text-muted">
            {{ $workoutCount }} {{ $workoutCount === 1 ? 'workout' : 'workouts' }} logged
            · Last workout {{ $lastWorkout ? \Carbon\Carbon::parse($lastWorkout)->format('M d, Y') : '–' }}
          </small>
        </div>
        @if($exerciseChoices->isNotEmpty())
          <div class="d-flex align-items-center gap-2">
            <label for="exercise" class="form-label mb-0 d-print-none">Exercise</label>
            <x-searchable-select id="exercise" class="d-print-none" style="min-width: 15rem" model="exercise" live size="sm"
                                 :options="$exerciseChoices->mapWithKeys(fn ($c) => [$c->exercise->id => $c->exercise->name.' ('.$c->workouts.')'])->all()"
                                 placeholder="Choose an exercise…"/>
            <span class="d-none d-print-inline fw-semibold">{{ $selectedExercise->name }}</span>
          </div>
        @endif
      </div>

      @if($exerciseChoices->isEmpty())
        <div class="card-body"><p class="text-muted mb-0">No workouts logged in this period.</p></div>
      @else
        @php $e = $selectedExercise; @endphp
        @if($exerciseChart)
          <div class="card-body pb-0">
            <small class="text-muted text-uppercase">{{ $e->name }} over time</small>
            @include('livewire.progress.partials.chart', ['options' => $exerciseChart, 'key' => 'exercise-'.$exercise.'-'.$range])
          </div>
        @endif

        {{-- Phones: one line per workout (not printed; the table prints). --}}
        <div class="d-flex justify-content-between px-4 pt-3 pb-2 d-md-none d-print-none">
          <small class="text-muted text-uppercase">{{ $e->name }}</small>
          <small class="text-muted">{{ count($rows) }} {{ count($rows) === 1 ? 'log' : 'logs' }}</small>
        </div>
        <ul class="list-group list-group-flush d-md-none d-print-none">
          @foreach(array_reverse($rows) as $row)
            @php
              $figures = collect([
                $row['sets'].' '.($row['sets'] === 1 ? 'set' : 'sets'),
                $e->tracks_weight && $row['best_weight'] !== null ? 'Heaviest '.AssessmentProgress::display($row['best_weight']).' lb' : null,
                $e->tracks_reps && $row['best_reps'] !== null ? 'Most reps: '.$row['best_reps'] : null,
                $e->tracks_duration && $row['best_duration'] !== null ? 'Longest '.Duration::format($row['best_duration']) : null,
                $e->tracks_distance && $row['best_distance'] !== null ? 'Longest '.number_format($row['best_distance']).' m' : null,
              ])->filter()->implode(' · ');
            @endphp
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2" wire:key="exercise-row-m-{{ $row['log_id'] }}">
              <span>
                <a href="{{ route('workout-logs.show', ['log' => $row['log_id']]) }}" class="d-block">{{ $row['date']->format('M d, Y') }}</a>
                <small class="text-muted">{{ $figures }}</small>
              </span>
              @include('livewire.progress.partials.targets-met')
            </li>
          @endforeach
        </ul>

        <div class="table-responsive d-none d-md-block d-print-block">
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
                <td>@include('livewire.progress.partials.targets-met')</td>
                <td class="text-end d-print-none"><a href="{{ route('workout-logs.show', ['log' => $row['log_id']]) }}">View log</a></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  @endif
</div>
