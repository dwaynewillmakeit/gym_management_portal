<?php

namespace App\Livewire\Progress;

use App\Models\BodyAssessment;
use App\Models\TrainingGroup;
use App\Models\WorkoutLog;
use App\Support\Progress\AssessmentProgress;
use App\Support\Progress\Period;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Group progress (C64, R47–R48): one row per current member the user can see,
 * with first vs latest key measurements and workouts logged in the period.
 */
class GroupProgress extends Component
{
  use AuthorizesRequests;

  /** Measurements compared in the member table. */
  public const METRICS = ['weight', 'body_fat', 'waist'];

  #[Locked]
  public int $groupId;

  #[Url]
  public string $range = Period::DEFAULT;

  public function mount(TrainingGroup $group): void
  {
    $this->authorize('viewProgress', $group);
    $this->groupId = $group->id;
    $this->range = Period::normalise($this->range);
  }

  public function hydrate(): void
  {
    $this->authorize('viewProgress', TrainingGroup::findOrFail($this->groupId));
  }

  public function render()
  {
    $group = TrainingGroup::findOrFail($this->groupId);
    $user = auth()->user();
    $this->range = Period::normalise($this->range);
    $start = Period::start($this->range);
    $canAssessments = $user->can('viewAny', BodyAssessment::class);
    $canWorkouts = $user->can('view workout logs');

    $clients = $group->currentMembers()->with('client')->get()
      ->pluck('client')->filter()
      ->filter(fn ($client) => $user->can('view', $client))
      ->sortBy(fn ($client) => mb_strtolower($client->name))
      ->values();
    $ids = $clients->pluck('id');

    $assessments = $canAssessments
      ? BodyAssessment::whereIn('client_id', $ids)
        ->when($start, fn ($q) => $q->where('assessed_on', '>=', $start->format('Y-m-d')))
        ->orderBy('assessed_on')->orderBy('id')
        ->get()->groupBy('client_id')
      : collect();
    $workouts = $canWorkouts
      ? WorkoutLog::whereIn('client_id', $ids)
        ->when($start, fn ($q) => $q->where('performed_on', '>=', $start->format('Y-m-d')))
        ->selectRaw('client_id, count(*) as workouts')->groupBy('client_id')->pluck('workouts', 'client_id')
      : collect();
    $lastWorkouts = $canWorkouts
      ? WorkoutLog::whereIn('client_id', $ids)->selectRaw('client_id, max(performed_on) as last_on')->groupBy('client_id')->pluck('last_on', 'client_id')
      : collect();

    $rows = $clients->map(fn ($client) => (object) [
      'client' => $client,
      'summary' => AssessmentProgress::summary($assessments->get($client->id, collect()), self::METRICS),
      'workouts' => (int) ($workouts[$client->id] ?? 0),
      'lastWorkout' => $lastWorkouts[$client->id] ?? null,
      'canOpen' => $user->can('viewProgress', $client),
    ]);

    return view('livewire.progress.group-progress', [
      'group' => $group,
      'rows' => $rows,
      'periods' => Period::OPTIONS,
      'periodLabel' => Period::label($this->range),
      'start' => $start,
      'canAssessments' => $canAssessments,
      'canWorkouts' => $canWorkouts,
      'metricKeys' => self::METRICS,
    ])->extends('layouts.app');
  }
}
