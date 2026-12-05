<?php

namespace App\Livewire\WorkoutLog;

use App\Actions\WorkoutLogs\SaveWorkoutLog;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\TrainingPlan;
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
 * Create or edit a workout log (C54–C56, R43, R44). New logs start blank,
 * from one of the client's plan workouts (?workout=) or from a scheduled
 * session (?session=, date fixed). Exercise choice, plan links and targets are
 * locked; the browser only edits notes and actual values.
 */
class Editor extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $clientId;

  #[Locked]
  public ?int $logId = null;

  #[Locked]
  public ?int $sessionId = null;

  #[Locked]
  public ?int $planId = null;

  #[Locked]
  public ?int $workoutId = null;

  /** Per exercise: exercise_id, plan_exercise_id, targets (one target array per set). */
  #[Locked]
  public array $rows = [];

  public string $performedOn = '';
  public string $name = '';
  public string $notes = '';

  /** Per exercise (same index as $rows): notes, sets of actual values. */
  public array $entries = [];

  public string $addExerciseId = '';

  /** What the exercises were loaded from (C94): "workout:ID", "routine:ID" or "blank". Display only. */
  public string $template = 'blank';

  public function mount(?Client $client = null, ?WorkoutLog $log = null): void
  {
    if ($log?->exists) {
      $this->authorize('update', $log);
      $this->loadLog($log);

      return;
    }

    abort_unless($client?->exists, 404);
    $this->authorize('createForClient', [WorkoutLog::class, $client]);

    $this->clientId = $client->id;
    $this->performedOn = BusinessDate::today()->format('Y-m-d');
    $this->name = 'Workout';

    if ($sessionId = (int) request()->query('session')) {
      $session = TrainingSession::whereKey($sessionId)
        ->whereHas('plan', fn ($p) => $p->where('client_id', $client->id))
        ->first();
      abort_unless($session, 404);

      if ($session->isCompleted() && $session->log) {
        $this->redirectRoute('workout-logs.show', ['log' => $session->log->id]);

        return;
      }
      abort_unless($session->isLoggable(), 404);

      $this->sessionId = $session->id;
      $this->planId = $session->training_plan_id;
      $this->performedOn = $session->session_date->format('Y-m-d');
      $workout = $session->workout;
      if ($workout && ! $workout->trashed()) {
        $this->fromWorkout($workout);
      } else {
        $this->name = $workout->name ?? 'Session';
      }
    } elseif ($workoutId = (int) request()->query('workout')) {
      $workout = TrainingPlanWorkout::whereKey($workoutId)
        ->whereHas('plan', fn ($p) => $p->where('client_id', $client->id))
        ->first();
      abort_unless($workout, 404);
      $this->fromWorkout($workout);
    }
  }

  public function render()
  {
    $exercises = Exercise::with('category:id,name')
      ->whereIn('id', array_column($this->rows, 'exercise_id'))
      ->get()->keyBy('id');
    $log = $this->logId ? WorkoutLog::find($this->logId) : null;

    $client = Client::find($this->clientId);

    return view('livewire.workout-log.editor', [
      'client' => $client,
      'templates' => $this->canPickTemplate() ? $this->templateOptions($client) : [],
      'log' => $log,
      'session' => $this->sessionId ? TrainingSession::with('trainer.user:id,name')->find($this->sessionId) : null,
      'workout' => $this->workoutId ? TrainingPlanWorkout::withTrashed()->with('plan:id,name')->find($this->workoutId) : null,
      'exercises' => $exercises,
      'choiceGroups' => Exercise::groupByCategory(Exercise::choices()),
      'columns' => WorkoutLogExercise::COLUMNS,
      'today' => BusinessDate::today()->format('Y-m-d'),
      'dateFixed' => $this->dateIsFixed(),
    ])->extends('layouts.app');
  }

  /**
   * Replace the exercises with a plan workout, a routine or nothing (C94). Only for a new
   * log that wasn't started from a session; the browser confirms before replacing entries.
   */
  public function loadTemplate(string $key): void
  {
    $client = $this->authorizeManage();
    abort_unless($this->canPickTemplate(), 403);

    [$type, $id] = array_pad(explode(':', $key, 2), 2, null);
    $id = (int) $id;

    $workout = null;
    $routine = null;
    if ($type === 'workout') {
      $workout = TrainingPlanWorkout::whereKey($id)->whereHas('plan', fn ($p) => $p->where('client_id', $client->id))->first();
    } elseif ($type === 'routine') {
      $routine = Routine::active()->find($id);
      $routine = $routine && auth()->user()->can('view', $routine) ? $routine : null;
    } elseif ($type !== 'blank') {
      return;
    }
    if ($type !== 'blank' && ! $workout && ! $routine) {
      $this->addError('template', 'That workout or routine is no longer available.');

      return;
    }

    $this->resetErrorBag();
    $this->rows = [];
    $this->entries = [];
    $this->planId = null;
    $this->workoutId = null;

    if ($workout) {
      $this->fromWorkout($workout);
    } elseif ($routine) {
      $this->fromRoutine($routine);
    } else {
      $this->template = 'blank';
      $this->name = '';
    }
  }

  public function addExercise(): void
  {
    $this->authorizeManage();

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

    $this->rows[] = ['exercise_id' => (int) $this->addExerciseId, 'plan_exercise_id' => null, 'targets' => []];
    $this->entries[] = ['notes' => '', 'sets' => self::withDone([SetEntries::BLANK_SET])];
    $this->addExerciseId = '';
  }

  public function removeExercise(int $index): void
  {
    $this->authorizeManage();

    unset($this->rows[$index], $this->entries[$index]);
    $this->rows = array_values($this->rows);
    $this->entries = array_values($this->entries);
  }

  public function addSet(int $index): void
  {
    $this->authorizeManage();

    if (! isset($this->rows[$index])) {
      return;
    }
    $sets = array_values($this->entries[$index]['sets'] ?? []);
    if (count($sets) >= WorkoutLogExercise::MAX_SETS) {
      return;
    }
    $sets[] = ['done' => false] + ($sets ? end($sets) : SetEntries::BLANK_SET); // copy the values, not the tick
    $this->entries[$index]['sets'] = $sets;
  }

  public function removeSet(int $index, int $set): void
  {
    $this->authorizeManage();

    $sets = array_values($this->entries[$index]['sets'] ?? []);
    if (count($sets) <= 1 || ! isset($sets[$set])) {
      return;
    }
    unset($sets[$set]);
    $this->entries[$index]['sets'] = array_values($sets);

    $targets = $this->rows[$index]['targets'] ?? [];
    if (isset($targets[$set])) {
      unset($targets[$set]);
      $this->rows[$index]['targets'] = array_values($targets);
    }
  }

  public function save(SaveWorkoutLog $action)
  {
    $client = $this->authorizeManage();
    $log = $this->logId ? WorkoutLog::findOrFail($this->logId) : null;
    $session = (! $log && $this->sessionId) ? TrainingSession::findOrFail($this->sessionId) : null;

    $this->entries = array_values($this->entries);
    $exercises = Exercise::whereIn('id', array_column($this->rows, 'exercise_id'))->get()->keyBy('id');

    $this->validateLog($exercises);

    $date = match (true) {
      $session !== null => $session->session_date->format('Y-m-d'),
      $log !== null && $log->training_session_id !== null => $log->performed_on->format('Y-m-d'),
      default => $this->performedOn,
    };
    $notes = trim($this->notes);

    $saved = $action->handle($client, $log, [
      'performed_on' => $date,
      'name' => trim($this->name),
      'notes' => $notes === '' ? null : $notes,
      'training_plan_id' => $this->planId,
      'training_plan_workout_id' => $this->workoutId,
    ], $this->exerciseValues($exercises), $session);

    session()->flash('success', $log ? 'Workout log updated.' : 'Workout logged.' . ($session ? ' The session is marked completed.' : ''));

    return $this->redirectRoute('workout-logs.show', ['log' => $saved->id]);
  }

  private function validateLog($exercises): void
  {
    $today = BusinessDate::today()->format('Y-m-d');
    $rules = [
      'name' => ['required', 'string', 'max:' . WorkoutLog::NAME_MAX],
      'notes' => ['nullable', 'string', 'max:' . WorkoutLog::NOTES_MAX],
    ];
    if (! $this->dateIsFixed()) {
      $rules['performedOn'] = ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:' . $today];
    }
    foreach (array_keys($this->rows) as $i) {
      $rules += SetEntries::rules("entries.$i", WorkoutLogExercise::MAX_SETS, WorkoutLogExercise::NOTES_MAX);
    }

    $errors = [];
    try {
      $this->validate($rules, [
        'name.required' => 'Give the workout a name.',
        'performedOn.before_or_equal' => 'The date can\'t be in the future.',
        'performedOn.after_or_equal' => 'The date can\'t be before 2000.',
      ] + SetEntries::messages('entries.*', WorkoutLogExercise::MAX_SETS));
    } catch (ValidationException $e) {
      $errors = $e->errors();
    }

    if ($this->rows === []) {
      $errors['rows'] = ['Add at least one exercise.'];
    }

    // Each set needs a value for at least one measure the exercise tracks.
    foreach ($this->rows as $i => $row) {
      $errors += SetEntries::emptySetErrors($exercises->get($row['exercise_id']), $this->entries[$i]['sets'] ?? [], "entries.$i");
      $errors += SetEntries::durationErrors($exercises->get($row['exercise_id']), $this->entries[$i]['sets'] ?? [], "entries.$i");
    }

    if ($errors) {
      throw ValidationException::withMessages($errors);
    }
  }

  private function exerciseValues($exercises): array
  {
    $out = [];
    foreach ($this->rows as $i => $row) {
      $exercise = $exercises->get($row['exercise_id']);
      $notes = trim((string) ($this->entries[$i]['notes'] ?? ''));
      $out[] = [
        'exercise_id' => $exercise->id,
        'training_plan_exercise_id' => $row['plan_exercise_id'],
        'notes' => $notes === '' ? null : $notes,
        'sets' => SetEntries::values($exercise, $this->entries[$i]['sets'], $row['targets']),
      ];
    }

    return $out;
  }

  private function dateIsFixed(): bool
  {
    return $this->sessionId !== null;
  }

  private function authorizeManage(): Client
  {
    if ($this->logId) {
      $log = WorkoutLog::findOrFail($this->logId);
      $this->authorize('update', $log);

      return $log->client;
    }

    $client = Client::findOrFail($this->clientId);
    $this->authorize('createForClient', [WorkoutLog::class, $client]);

    return $client;
  }

  private function fromWorkout(TrainingPlanWorkout $workout): void
  {
    $this->planId = $workout->training_plan_id;
    $this->workoutId = $workout->id;
    $this->name = $workout->name;
    $this->template = 'workout:' . $workout->id;

    foreach ($workout->exercises()->with(['exercise', 'sets'])->get() as $planExercise) {
      $targets = $planExercise->setTargets();
      $this->rows[] = [
        'exercise_id' => $planExercise->exercise_id,
        'plan_exercise_id' => $planExercise->id,
        'targets' => $targets,
      ];
      $this->entries[] = [
        'notes' => '',
        'sets' => self::withDone(SetEntries::fromTargets($targets)),
      ];
    }
  }

  /** Routine start (C94): targets copied from the routine's sets; no plan link. */
  private function fromRoutine(Routine $routine): void
  {
    $this->name = $routine->name;
    $this->template = 'routine:' . $routine->id;

    foreach ($routine->exercises()->with(['exercise', 'sets'])->get() as $routineExercise) {
      $targets = $routineExercise->setTargets();
      $this->rows[] = [
        'exercise_id' => $routineExercise->exercise_id,
        'plan_exercise_id' => null,
        'targets' => $targets,
      ];
      $this->entries[] = [
        'notes' => '',
        'sets' => self::withDone(SetEntries::fromTargets($targets)),
      ];
    }
  }

  /** A template can be picked on a new log that wasn't started from a session. */
  private function canPickTemplate(): bool
  {
    return $this->logId === null && $this->sessionId === null;
  }

  /** Grouped options for the template picker: the client's current / upcoming plan workouts, routines, blank. */
  private function templateOptions(Client $client): array
  {
    $today = BusinessDate::today();
    $options = ['Start fresh' => ['blank' => 'Blank workout (name it yourself)']];

    $plans = TrainingPlan::where('client_id', $client->id)
      ->with('workouts:id,training_plan_id,name,position')
      ->inDisplayOrder($today)->get()
      ->reject(fn ($plan) => $plan->status($today) === TrainingPlan::STATUS_FINISHED);
    foreach ($plans as $plan) {
      foreach ($plan->workouts as $workout) {
        $options['Plan: ' . $plan->name]['workout:' . $workout->id] = $workout->name;
      }
    }

    $user = auth()->user();
    foreach (Routine::choicesFor($user) as $routine) {
      $owner = $routine->owner_id !== $user->id ? ' — ' . $routine->owner?->name : '';
      $options['Routines']['routine:' . $routine->id] = $routine->name . $owner;
    }

    return $options;
  }

  /** Adds the Done tick (unticked) to set inputs. */
  private static function withDone(array $sets): array
  {
    return array_map(fn ($set) => $set + ['done' => false], $sets);
  }

  private function loadLog(WorkoutLog $log): void
  {
    $this->clientId = $log->client_id;
    $this->logId = $log->id;
    $this->sessionId = $log->training_session_id;
    $this->planId = $log->training_plan_id;
    $this->workoutId = $log->training_plan_workout_id;
    $this->performedOn = $log->performed_on->format('Y-m-d');
    $this->name = $log->name;
    $this->notes = (string) $log->notes;

    foreach ($log->exercises()->with('sets')->get() as $row) {
      $this->rows[] = [
        'exercise_id' => $row->exercise_id,
        'plan_exercise_id' => $row->training_plan_exercise_id,
        'targets' => $row->sets->map(fn ($s) => [
          'target_reps' => $s->target_reps,
          'target_weight' => $s->target_weight,
          'target_duration_seconds' => $s->target_duration_seconds,
          'target_distance_m' => $s->target_distance_m,
        ])->values()->all(),
      ];
      $this->entries[] = [
        'notes' => (string) $row->notes,
        // null (not recorded, R60) stays null unless the tick is changed.
        'sets' => $row->sets->map(fn ($s) => SetEntries::inputs($s->toArray(), '') + ['done' => $s->is_completed])->values()->all()
          ?: self::withDone([SetEntries::BLANK_SET]),
      ];
    }
  }
}
