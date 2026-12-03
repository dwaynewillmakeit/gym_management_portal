@extends('documents.layout')
@php use App\Support\Progress\AssessmentProgress; use App\Support\Duration; use App\Support\Assessments\Metrics; @endphp

@section('title', 'Progress report – ' . $client->name)

@section('heading')
  <h1 style="color:#384551">Progress report</h1>
  <div><strong>{{ $client->name }}</strong></div>
  <div class="muted">{{ $periodLabel }}{{ $start ? ' (' . $start->format('M d, Y') . ' – ' . \App\Support\BusinessDate::today()->format('M d, Y') . ')' : '' }}</div>
@endsection

@section('content')
  @php
    $fmt = function ($key, $value) {
      if ($value === null) { return '–'; }
      return $key === 'best_duration' ? Duration::format((int) $value) : AssessmentProgress::display((string) $value);
    };
  @endphp

  @if($summary !== null)
    <h2>Body assessments ({{ $assessmentCount }})</h2>
    @if($summary === [])
      <p class="muted">No assessments in this period.</p>
    @else
      <table class="data">
        <thead><tr><th>Measurement</th><th>First</th><th>Latest</th><th class="right">Change</th></tr></thead>
        <tbody>
        @foreach($summary as $key => $row)
          <tr>
            <td>{{ Metrics::labelWithUnit($key) }}</td>
            <td>{{ AssessmentProgress::display($row['first']) }} <span class="muted">({{ $row['first_on']->format('M d, Y') }})</span></td>
            <td>{{ AssessmentProgress::display($row['latest']) }} <span class="muted">({{ $row['latest_on']->format('M d, Y') }})</span></td>
            <td class="right"><strong>{{ $row['change'] === null ? '–' : AssessmentProgress::display($row['change'], true) }}</strong></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  @endif

  @if($exercises !== null)
    <h2>Workouts ({{ $workoutCount }})</h2>
    @if($exercises === [])
      <p class="muted">No workouts logged in this period.</p>
    @else
      <table class="data">
        <thead><tr><th>Exercise</th><th class="right">Workouts</th><th>Measure</th><th class="right">First</th><th class="right">Latest</th><th class="right">Best</th><th class="right">Targets met</th></tr></thead>
        <tbody>
        @foreach($exercises as $e)
          <tr>
            <td>{{ $e['name'] }}</td>
            <td class="right">{{ $e['workouts'] }}</td>
            <td>{{ $e['label'] }}</td>
            <td class="right">{{ $fmt($e['key'], $e['first']) }}</td>
            <td class="right">{{ $fmt($e['key'], $e['latest']) }}</td>
            <td class="right">{{ $fmt($e['key'], $e['best'] === null ? null : ($e['key'] === 'best_weight' ? number_format($e['best'], 2, '.', '') : $e['best'])) }}</td>
            <td class="right">{{ $e['targetsSet'] ? $e['targetsMet'] . ' / ' . $e['targetsSet'] : '–' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  @endif
@endsection
