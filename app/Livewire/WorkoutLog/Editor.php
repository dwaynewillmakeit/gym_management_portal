<?php

namespace App\Livewire\WorkoutLog;

use App\Actions\WorkoutLogs\SaveWorkoutLog;
use App\Livewire\Forms\RoutineExerciseForm;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Support\BusinessDate;
use App\Support\Duration;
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

  private const BLANK_SET = ['reps' => '', 'weight' => '', 'duration' => '', 'distance' => ''];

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

    return view('livewire.workout-log.editor', [
      'client' => Client::find($this->clientId),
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
    $this->entries[] = ['notes' => '', 'sets' => [self::BLANK_SET]];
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
    $sets[] = $sets ? end($sets) : self::BLANK_SET;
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
      $rules["entries.$i.notes"] = ['nullable', 'string', 'max:' . WorkoutLogExercise::NOTES_MAX];
      $rules["entries.$i.sets"] = ['required', 'array', 'min:1', 'max:' . WorkoutLogExercise::MAX_SETS];
      $rules["entries.$i.sets.*.reps"] = ['nullable', 'integer', 'min:0', 'max:1000'];
      $rules["entries.$i.sets.*.weight"] = ['nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,2'];
      $rules["entries.$i.sets.*.duration"] = ['nullable', 'string', function ($attribute, $value, $fail) {
        $seconds = Duration::parse($value);
        if ($seconds === null) {
          $fail('Use seconds, m:ss or h:mm:ss.');
        } elseif ($seconds < 1 || $seconds > RoutineExerciseForm::DURATION_MAX) {
          $fail('Between 1 second and 6 hours.');
        }
      }];
      $rules["entries.$i.sets.*.distance"] = ['nullable', 'integer', 'min:1', 'max:100000'];
    }

    $errors = [];
    try {
      $this->validate($rules, [
        'name.required' => 'Give the workout a name.',
        'performedOn.before_or_equal' => 'The date can\'t be in the future.',
        'performedOn.after_or_equal' => 'The date can\'t be before 2000.',
        'entries.*.sets.*.reps.*' => 'Whole number, 0–1000.',
        'entries.*.sets.*.weight.*' => '0–2000 lb, up to 2 decimals.',
        'entries.*.sets.*.distance.*' => 'Whole metres, 1–100,000.',
        'entries.*.sets.max' => 'At most ' . WorkoutLogExercise::MAX_SETS . ' sets.',
      ]);
    } catch (ValidationException $e) {
      $errors = $e->errors();
    }

    if ($this->rows === []) {
      $errors['rows'] = ['Add at least one exercise.'];
    }

    // Each set needs a value for at least one measure the exercise tracks.
    foreach ($this->rows as $i => $row) {
      $exercise = $exercises->get($row['exercise_id']);
      foreach (array_values($this->entries[$i]['sets'] ?? []) as $j => $set) {
        $filled = collect(self::INPUTS)->contains(fn ($input, $flag) => $exercise?->{$flag} && trim((string) ($set[$input] ?? '')) !== '');
        if (! $filled && ! isset($errors["entries.$i.sets.$j"])) {
          $errors["entries.$i.sets.$j"] = ['Enter a value or remove the set.'];
        }
      }
    }

    if ($errors) {
      throw ValidationException::withMessages($errors);
    }
  }

  /** Measure flag => input key. */
  private const INPUTS = [
    'tracks_reps' => 'reps',
    'tracks_weight' => 'weight',
    'tracks_duration' => 'duration',
    'tracks_distance' => 'distance',
  ];

  private function exerciseValues($exercises): array
  {
    $out = [];
    foreach ($this->rows as $i => $row) {
      $exercise = $exercises->get($row['exercise_id']);
      $notes = trim((string) ($this->entries[$i]['notes'] ?? ''));
      $sets = [];
      foreach (array_values($this->entries[$i]['sets']) as $j => $set) {
        $target = $row['targets'][$j] ?? [];
        $sets[] = [
          'reps' => $exercise->tracks_reps ? $this->intOrNull($set['reps'] ?? null) : null,
          'weight' => $exercise->tracks_weight && trim((string) ($set['weight'] ?? '')) !== ''
            ? number_format((float) $set['weight'], 2, '.', '') : null,
          'duration_seconds' => $exercise->tracks_duration ? Duration::parse($set['duration'] ?? null) : null,
          'distance_m' => $exercise->tracks_distance ? $this->intOrNull($set['distance'] ?? null) : null,
          'target_reps' => $target['target_reps'] ?? null,
          'target_weight' => $target['target_weight'] ?? null,
          'target_duration_seconds' => $target['target_duration_seconds'] ?? null,
          'target_distance_m' => $target['target_distance_m'] ?? null,
        ];
      }
      $out[] = [
        'exercise_id' => $exercise->id,
        'training_plan_exercise_id' => $row['plan_exercise_id'],
        'notes' => $notes === '' ? null : $notes,
        'sets' => $sets,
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

    foreach ($workout->exercises()->with(['exercise', 'sets'])->get() as $planExercise) {
      $targets = $planExercise->setTargets();
      $this->rows[] = [
        'exercise_id' => $planExercise->exercise_id,
        'plan_exercise_id' => $planExercise->id,
        'targets' => $targets,
      ];
      $this->entries[] = [
        'notes' => '',
        'sets' => array_map(fn ($t) => $this->inputs($t, 'target_'), $targets) ?: [self::BLANK_SET],
      ];
    }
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
        'sets' => $row->sets->map(fn ($s) => $this->inputs($s->toArray(), ''))->values()->all() ?: [self::BLANK_SET],
      ];
    }
  }

  /** Stored values (with an optional column prefix) as input strings. */
  private function inputs(array $values, string $prefix): array
  {
    $reps = $values[$prefix . 'reps'] ?? null;
    $weight = $values[$prefix . 'weight'] ?? null;
    $distance = $values[$prefix . 'distance_m'] ?? null;

    return [
      'reps' => $reps === null ? '' : (string) $reps,
      'weight' => $weight === null ? '' : rtrim(rtrim((string) $weight, '0'), '.'),
      'duration' => Duration::forInput($values[$prefix . 'duration_seconds'] ?? null),
      'distance' => $distance === null ? '' : (string) $distance,
    ];
  }

  private function intOrNull($value): ?int
  {
    return ($value === null || trim((string) $value) === '') ? null : (int) $value;
  }
}
