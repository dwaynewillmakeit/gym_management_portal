<?php

namespace App\Livewire\Progress;

use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\WorkoutLog;
use App\Support\Assessments\Metrics;
use App\Support\Progress\AssessmentProgress;
use App\Support\Progress\ExerciseProgress;
use App\Support\Progress\Period;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * A client's progress over a period (C62–C63, R47–R48): body assessment
 * changes and per-exercise workout performance, with charts and a print
 * layout. Each section shows only with its own permission.
 */
class ClientProgress extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $clientId;

  #[Url]
  public string $range = Period::DEFAULT;

  #[Url]
  public string $metric = '';

  #[Url]
  public string $exercise = '';

  public function mount(Client $client): void
  {
    $this->authorize('viewProgress', $client);
    $this->clientId = $client->id;
    $this->range = Period::normalise($this->range);
  }

  public function hydrate(): void
  {
    $this->authorize('viewProgress', Client::findOrFail($this->clientId));
  }

  public function render()
  {
    $client = Client::findOrFail($this->clientId);
    $user = auth()->user();
    $this->range = Period::normalise($this->range);
    $start = Period::start($this->range);

    $data = [
      'client' => $client,
      'periods' => Period::OPTIONS,
      'periodLabel' => Period::label($this->range),
      'start' => $start,
      'canAssessments' => $user->can('viewAny', BodyAssessment::class),
      'canWorkouts' => $user->can('viewForClient', [WorkoutLog::class, $client]),
      'metrics' => Metrics::ALL,
      'canEmail' => $user->can('send', [\App\Models\ClientMessage::class, $client, 'progress']), // MVP 14
    ];

    if ($data['canAssessments']) {
      $assessments = AssessmentProgress::inPeriod($client, $start);
      $summary = AssessmentProgress::summary($assessments);
      if (! isset($summary[$this->metric])) {
        $this->metric = isset($summary['weight']) ? 'weight' : (string) array_key_first($summary);
      }
      $series = $this->metric !== '' ? AssessmentProgress::series($assessments, $this->metric) : [];
      $data += [
        'assessmentCount' => $assessments->count(),
        'summary' => $summary,
        'assessmentChart' => count($series) > 1 ? $this->lineChart(
          [['name' => Metrics::labelWithUnit($this->metric), 'data' => array_column($series, 'value')]],
          array_map(fn ($p) => \Carbon\Carbon::parse($p['date'])->format('M d, Y'), $series),
        ) : null,
      ];
    }

    if ($data['canWorkouts']) {
      $choices = ExerciseProgress::choices($client, $start);
      $selected = $choices->firstWhere('exercise.id', (int) $this->exercise) ?? $choices->first();
      $this->exercise = $selected ? (string) $selected->exercise->id : '';
      $rows = $selected ? ExerciseProgress::rows($client, $selected->exercise, $start) : [];
      $data += [
        'workoutCount' => ExerciseProgress::logs($client, $start)->count(),
        'lastWorkout' => ExerciseProgress::logs($client, null)->max('performed_on'),
        'exerciseChoices' => $choices,
        'selectedExercise' => $selected?->exercise,
        'rows' => $rows,
        'exerciseChart' => $selected && count($rows) > 1 ? $this->exerciseChart($selected->exercise, $rows) : null,
      ];
    }

    return view('livewire.progress.client-progress', $data)->extends('layouts.app');
  }

  /** The exercise's main figures over time: weight (and volume), else reps, duration or distance. */
  private function exerciseChart($exercise, array $rows): ?array
  {
    $series = [];
    if ($exercise->tracks_weight) {
      $series[] = ['name' => 'Heaviest weight (lb)', 'data' => array_map(fn ($r) => $r['best_weight'] === null ? null : (float) $r['best_weight'], $rows)];
      if ($exercise->tracks_reps) {
        $series[] = ['name' => 'Volume (lb)', 'data' => array_map(fn ($r) => $r['volume'] === null ? null : (float) $r['volume'], $rows)];
      }
    } elseif ($exercise->tracks_reps) {
      $series[] = ['name' => 'Most reps', 'data' => array_column($rows, 'best_reps')];
    } elseif ($exercise->tracks_duration) {
      $series[] = ['name' => 'Longest duration (min)', 'data' => array_map(fn ($r) => $r['best_duration'] === null ? null : round($r['best_duration'] / 60, 2), $rows)];
    } elseif ($exercise->tracks_distance) {
      $series[] = ['name' => 'Longest distance (m)', 'data' => array_column($rows, 'best_distance')];
    }

    return $series ? $this->lineChart($series, array_map(fn ($r) => $r['date']->format('M d, Y'), $rows), count($series) > 1) : null;
  }

  /** ApexCharts options for a simple line chart (two y-axes when $twoAxes). */
  private function lineChart(array $series, array $categories, bool $twoAxes = false): array
  {
    $axis = fn ($name, $opposite = false) => ['title' => ['text' => $name], 'opposite' => $opposite, 'decimalsInFloat' => 1];

    return [
      'chart' => ['type' => 'line', 'height' => 280, 'toolbar' => ['show' => false], 'animations' => ['enabled' => false], 'fontFamily' => 'Public Sans, sans-serif'],
      'series' => $series,
      'xaxis' => ['categories' => $categories],
      'yaxis' => $twoAxes ? [$axis($series[0]['name']), $axis($series[1]['name'], true)] : [$axis($series[0]['name'])],
      'stroke' => ['width' => 3, 'curve' => 'straight'],
      'markers' => ['size' => 4],
      'colors' => ['#696cff', '#03c3ec'],
      'legend' => ['show' => count($series) > 1],
      'dataLabels' => ['enabled' => false],
    ];
  }
}
