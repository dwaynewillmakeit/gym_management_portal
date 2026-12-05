<?php

namespace App\Livewire\WorkoutLog;

use App\Actions\WorkoutLogs\SaveGroupWorkoutLogs;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainingGroup;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Support\BusinessDate;
use App\Support\WorkoutLogs\SetEntries;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Log a group workout (C58–C60, R45, R46): tick the members present, enter
 * each member's sets (one tab per member) and save one workout log per
 * member. Started from a group session (?session=, date fixed; reopened to
 * log missed members) or a group plan workout (?workout=). Exercises are
 * shared; sets are per member. Structure and targets are locked.
 */
class GroupEditor extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $groupId;

  #[Locked]
  public ?int $sessionId = null;

  #[Locked]
  public ?int $planId = null;

  #[Locked]
  public ?int $workoutId = null;

  /** Members who can be logged here (eligible, not yet logged), in display order. */
  #[Locked]
  public array $memberIds = [];

  /** Shared exercise list: exercise_id, plan_exercise_id. */
  #[Locked]
  public array $rows = [];

  /** [clientId => [exercise index => one target array per set]]. */
  #[Locked]
  public array $targets = [];

  public string $performedOn = '';
  public string $name = '';

  /** [clientId => bool] attended. */
  public array $present = [];

  /** [clientId => [exercise index => notes, sets]]. */
  public array $entries = [];

  /** [clientId => notes for that member's log]. */
  public array $memberNotes = [];

  public ?int $activeMemberId = null;

  public string $addExerciseId = '';

  public function mount(TrainingGroup $group): void
  {
    $this->authorize('createForGroup', [WorkoutLog::class, $group]);

    $this->groupId = $group->id;
    $this->performedOn = BusinessDate::today()->format('Y-m-d');
    $template = ['name' => 'Session', 'rows' => [], 'targets' => []];

    if ($sessionId = (int) request()->query('session')) {
      $session = TrainingSession::whereKey($sessionId)
        ->whereHas('plan', fn ($p) => $p->where('training_group_id', $group->id))
        ->first();
      abort_unless($session && $session->isGroupLoggable(), 404);

      $this->sessionId = $session->id;
      $this->planId = $session->training_plan_id;
      $this->performedOn = $session->session_date->format('Y-m-d');
      $workout = $session->workout;
      if ($workout && ! $workout->trashed()) {
        $template = $this->fromWorkout($workout);
      } elseif ($workout) {
        $template['name'] = $workout->name;
      }
    } elseif ($workoutId = (int) request()->query('workout')) {
      $workout = TrainingPlanWorkout::whereKey($workoutId)
        ->whereHas('plan', fn ($p) => $p->where('training_group_id', $group->id))
        ->first();
      abort_unless($workout, 404);
      $template = $this->fromWorkout($workout);
    } else {
      abort(404);
    }

    $this->name = $template['name'];
    $this->rows = $template['rows'];
    $logged = $this->loggedClientIds();

    foreach ($this->memberRows($group) as $member) {
      $client = $member->client;
      if (in_array($client->id, $logged, true) || ! auth()->user()->can('createForClient', [WorkoutLog::class, $client])) {
        continue;
      }
      $this->memberIds[] = $client->id;
      $this->present[$client->id] = true;
      $this->memberNotes[$client->id] = '';
      $this->targets[$client->id] = $template['targets'];
      $this->entries[$client->id] = array_map(fn ($t) => ['notes' => '', 'sets' => SetEntries::fromTargets($t)], $template['targets']);
    }

    $this->activeMemberId = $this->memberIds[0] ?? null;
  }

  public function render()
  {
    $group = TrainingGroup::findOrFail($this->groupId);
    $session = $this->sessionId ? TrainingSession::with(['trainer.user:id,name', 'logs.client:id,name'])->find($this->sessionId) : null;
    $user = auth()->user();

    // Every current member, with why they can't be ticked when they can't.
    $members = $this->memberRows($group)->map(function ($member) use ($user, $session) {
      $client = $member->client;
      $log = $session?->logs->firstWhere('client_id', $client->id);

      return (object) [
        'client' => $client,
        'log' => $log,
        'blocked' => match (true) {
          $log !== null, in_array($client->id, $this->memberIds, true) => null,
          ! $client->isActive() => 'Inactive client',
          default => 'Not available to you',
        },
      ];
    });

    return view('livewire.workout-log.group-editor', [
      'group' => $group,
      'session' => $session,
      'workout' => $this->workoutId ? TrainingPlanWorkout::withTrashed()->with('plan:id,name')->find($this->workoutId) : null,
      'members' => $members,
      'otherLogs' => $session ? $session->logs->whereNotIn('client_id', $members->pluck('client.id')) : collect(),
      'presentIds' => $this->presentIds(),
      'names' => Client::whereKey($this->memberIds)->pluck('name', 'id'),
      'exercises' => Exercise::with('category:id,name')->whereIn('id', array_column($this->rows, 'exercise_id'))->get()->keyBy('id'),
      'choiceGroups' => Exercise::groupByCategory(Exercise::choices()),
      'columns' => WorkoutLogExercise::COLUMNS,
      'today' => BusinessDate::today()->format('Y-m-d'),
      'backUrl' => route('training-plans.show', ['plan' => $this->planId]),
    ])->extends('layouts.app');
  }

  public function updatedPresent(): void
  {
    $this->present = collect($this->memberIds)->mapWithKeys(fn ($id) => [$id => (bool) ($this->present[$id] ?? false)])->all();
    if (! in_array($this->activeMemberId, $this->presentIds(), true)) {
      $this->activeMemberId = $this->presentIds()[0] ?? null;
    }
  }

  public function selectMember($clientId): void
  {
    $clientId = (int) $clientId;
    if (in_array($clientId, $this->presentIds(), true)) {
      $this->activeMemberId = $clientId;
    }
  }

  public function addExercise(): void
  {
    $this->authorizeGroup();

    $this->validate([
      'addExerciseId' => ['required', 'integer', Rule::exists('exercises', 'id')->where('is_active', true)],
    ], [
      'addExerciseId.required' => 'Choose an exercise.',
      'addExerciseId.*' => 'Choose an active exercise.',
    ]);

    if (count($this->rows) >= WorkoutLog::MAX_EXERCISES) {
      $this->addError('addExerciseId', 'At most ' . WorkoutLog::MAX_EXERCISES . ' exercises.');

      return;
    }

    $this->rows[] = ['exercise_id' => (int) $this->addExerciseId, 'plan_exercise_id' => null];
    foreach ($this->memberIds as $id) {
      $this->targets[$id][] = [];
      $this->entries[$id][] = ['notes' => '', 'sets' => [SetEntries::BLANK_SET]];
    }
    $this->addExerciseId = '';
  }

  public function removeExercise(int $index): void
  {
    $this->authorizeGroup();

    if (! isset($this->rows[$index])) {
      return;
    }
    unset($this->rows[$index]);
    $this->rows = array_values($this->rows);
    foreach ($this->memberIds as $id) {
      unset($this->targets[$id][$index], $this->entries[$id][$index]);
      $this->targets[$id] = array_values($this->targets[$id]);
      $this->entries[$id] = array_values($this->entries[$id]);
    }
  }

  public function addSet($clientId, int $index): void
  {
    $this->authorizeGroup();

    $clientId = (int) $clientId;
    if (! in_array($clientId, $this->memberIds, true) || ! isset($this->rows[$index])) {
      return;
    }
    $sets = array_values($this->entries[$clientId][$index]['sets'] ?? []);
    if (count($sets) >= WorkoutLogExercise::MAX_SETS) {
      return;
    }
    $sets[] = $sets ? end($sets) : SetEntries::BLANK_SET;
    $this->entries[$clientId][$index]['sets'] = $sets;
  }

  public function removeSet($clientId, int $index, int $set): void
  {
    $this->authorizeGroup();

    $clientId = (int) $clientId;
    if (! in_array($clientId, $this->memberIds, true)) {
      return;
    }
    $sets = array_values($this->entries[$clientId][$index]['sets'] ?? []);
    if (count($sets) <= 1 || ! isset($sets[$set])) {
      return;
    }
    unset($sets[$set]);
    $this->entries[$clientId][$index]['sets'] = array_values($sets);

    $targets = $this->targets[$clientId][$index] ?? [];
    if (isset($targets[$set])) {
      unset($targets[$set]);
      $this->targets[$clientId][$index] = array_values($targets);
    }
  }

  /** Copies the shown member's sets (and their targets) for one exercise to every other member present. */
  public function copyToAll(int $index): void
  {
    $this->authorizeGroup();

    $from = $this->activeMemberId;
    if (! in_array($from, $this->presentIds(), true) || ! isset($this->rows[$index])) {
      return;
    }
    $sets = array_values($this->entries[$from][$index]['sets'] ?? []);
    foreach ($this->presentIds() as $id) {
      if ($id !== $from) {
        $this->entries[$id][$index]['sets'] = $sets;
        $this->targets[$id][$index] = $this->targets[$from][$index] ?? [];
      }
    }
  }

  public function save(SaveGroupWorkoutLogs $action)
  {
    $this->authorizeGroup();
    $session = $this->sessionId ? TrainingSession::findOrFail($this->sessionId) : null;
    abort_if($session && ! $session->isGroupLoggable(), 404);

    $presentIds = $this->presentIds();
    $clients = Client::whereKey($presentIds)->get()->keyBy('id');
    foreach ($presentIds as $id) {
      $this->authorize('createForClient', [WorkoutLog::class, $clients->get($id) ?? abort(404)]);
    }

    $exercises = Exercise::whereIn('id', array_column($this->rows, 'exercise_id'))->get()->keyBy('id');
    $this->validateLogs($exercises, $presentIds);

    $members = [];
    foreach ($presentIds as $id) {
      $notes = trim((string) ($this->memberNotes[$id] ?? ''));
      $members[$id] = ['notes' => $notes === '' ? null : $notes, 'exercises' => $this->exerciseValues($exercises, $id)];
    }

    $saved = $action->handle([
      'performed_on' => $session ? $session->session_date->format('Y-m-d') : $this->performedOn,
      'name' => trim($this->name),
      'training_plan_id' => $this->planId,
      'training_plan_workout_id' => $this->workoutId,
    ], $members, $session);

    $count = $saved->count();
    session()->flash('success', 'Workout logged for ' . $count . ' ' . ($count === 1 ? 'member' : 'members') . '.'
      . ($session ? ' The session is marked completed.' : ''));

    return $this->redirectRoute('training-plans.show', ['plan' => $this->planId]);
  }

  private function validateLogs($exercises, array $presentIds): void
  {
    $rules = ['name' => ['required', 'string', 'max:' . WorkoutLog::NAME_MAX]];
    if ($this->sessionId === null) {
      $rules['performedOn'] = ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:' . BusinessDate::today()->format('Y-m-d')];
    }
    foreach ($presentIds as $id) {
      $rules["memberNotes.$id"] = ['nullable', 'string', 'max:' . WorkoutLog::NOTES_MAX];
      foreach (array_keys($this->rows) as $i) {
        $rules += SetEntries::rules("entries.$id.$i", WorkoutLogExercise::MAX_SETS, WorkoutLogExercise::NOTES_MAX);
      }
    }

    $errors = [];
    try {
      $this->validate($rules, [
        'name.required' => 'Give the workout a name.',
        'performedOn.before_or_equal' => 'The date can\'t be in the future.',
        'performedOn.after_or_equal' => 'The date can\'t be before 2000.',
      ] + SetEntries::messages('entries.*.*', WorkoutLogExercise::MAX_SETS));
    } catch (ValidationException $e) {
      $errors = $e->errors();
    }

    if ($presentIds === []) {
      $errors['present'] = ['Tick at least one member who attended.'];
    }
    if ($this->rows === []) {
      $errors['rows'] = ['Add at least one exercise.'];
    }
    foreach ($presentIds as $id) {
      foreach ($this->rows as $i => $row) {
        $errors += SetEntries::emptySetErrors($exercises->get($row['exercise_id']), $this->entries[$id][$i]['sets'] ?? [], "entries.$id.$i");
        $errors += SetEntries::durationErrors($exercises->get($row['exercise_id']), $this->entries[$id][$i]['sets'] ?? [], "entries.$id.$i");
      }
    }

    if ($errors) {
      // Show the first member with a problem when the shown one has none.
      $withErrors = collect($presentIds)->filter(fn ($id) => collect($errors)->keys()->contains(fn ($k) => str_starts_with($k, "entries.$id.") || str_starts_with($k, "memberNotes.$id")));
      if ($withErrors->isNotEmpty() && ! $withErrors->contains($this->activeMemberId)) {
        $this->activeMemberId = $withErrors->first();
      }

      throw ValidationException::withMessages($errors);
    }
  }

  private function exerciseValues($exercises, int $clientId): array
  {
    $out = [];
    foreach ($this->rows as $i => $row) {
      $exercise = $exercises->get($row['exercise_id']);
      $notes = trim((string) ($this->entries[$clientId][$i]['notes'] ?? ''));
      $out[] = [
        'exercise_id' => $exercise->id,
        'training_plan_exercise_id' => $row['plan_exercise_id'],
        'notes' => $notes === '' ? null : $notes,
        'sets' => SetEntries::values($exercise, $this->entries[$clientId][$i]['sets'] ?? [], $this->targets[$clientId][$i] ?? []),
      ];
    }

    return $out;
  }

  /** @return int[] members ticked as present, in display order. */
  private function presentIds(): array
  {
    return array_values(array_filter($this->memberIds, fn ($id) => ! empty($this->present[$id])));
  }

  private function loggedClientIds(): array
  {
    return $this->sessionId
      ? WorkoutLog::where('training_session_id', $this->sessionId)->pluck('client_id')->map(fn ($id) => (int) $id)->all()
      : [];
  }

  private function memberRows(TrainingGroup $group)
  {
    return $group->currentMembers()->with('client')->get()
      ->filter(fn ($m) => $m->client !== null)
      ->sortBy(fn ($m) => mb_strtolower($m->client->name))
      ->values();
  }

  private function authorizeGroup(): TrainingGroup
  {
    $group = TrainingGroup::findOrFail($this->groupId);
    $this->authorize('createForGroup', [WorkoutLog::class, $group]);

    return $group;
  }

  /** @return array{name: string, rows: array, targets: array} */
  private function fromWorkout(TrainingPlanWorkout $workout): array
  {
    $this->planId = $workout->training_plan_id;
    $this->workoutId = $workout->id;
    $rows = [];
    $targets = [];

    foreach ($workout->exercises()->with(['exercise', 'sets'])->get() as $planExercise) {
      $rows[] = ['exercise_id' => $planExercise->exercise_id, 'plan_exercise_id' => $planExercise->id];
      $targets[] = $planExercise->setTargets();
    }

    return ['name' => $workout->name, 'rows' => $rows, 'targets' => $targets];
  }
}
