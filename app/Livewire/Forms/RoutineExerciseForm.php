<?php

namespace App\Livewire\Forms;

use App\Models\Exercise;
use App\Models\RoutineExercise;
use App\Support\Duration;
use App\Support\WorkoutLogs\SetEntries;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * One routine exercise with its set rows (C43, R34, R35). Only targets for
 * the measures the exercise tracks are kept; the rest are cleared.
 */
class RoutineExerciseForm extends Form
{
  public const DURATION_MAX = 21600; // 6 hours

  private const BLANK_SET = SetEntries::BLANK_SET;

  /** Exercise the routine row already uses (kept even if deactivated later). */
  protected ?int $keepExerciseId = null;

  public string $exercise_id = '';
  public string $rest_seconds = '';
  public string $notes = '';
  public array $sets = [self::BLANK_SET];

  /** @param RoutineExercise|\App\Models\TrainingPlanExercise $row (same columns and sets) */
  public function setRoutineExercise($row): void
  {
    $this->reset();
    $this->exercise_id = (string) $row->exercise_id;
    $this->rest_seconds = $row->rest_seconds === null ? '' : (string) $row->rest_seconds;
    $this->notes = (string) $row->notes;
    $this->sets = $row->sets->map(fn ($set) => [
      'reps' => $set->target_reps === null ? '' : (string) $set->target_reps,
      'weight' => $set->target_weight === null ? '' : rtrim(rtrim((string) $set->target_weight, '0'), '.'),
      'duration_min' => Duration::toInputs($set->target_duration_seconds)['min'],
      'duration_sec' => Duration::toInputs($set->target_duration_seconds)['sec'],
      'distance' => $set->target_distance_m === null ? '' : (string) $set->target_distance_m,
    ])->values()->all() ?: [self::BLANK_SET];
  }

  /** Adds a set, copying the last one so similar sets are quick to enter. */
  public function addSet(): void
  {
    if (count($this->sets) >= RoutineExercise::MAX_SETS) {
      return;
    }
    $this->sets[] = $this->sets ? end($this->sets) : self::BLANK_SET;
  }

  public function removeSet(int $index): void
  {
    if (count($this->sets) <= 1) {
      return;
    }
    unset($this->sets[$index]);
    $this->sets = array_values($this->sets);
  }

  protected function rules(): array
  {
    return [
      'exercise_id' => [
        'required', 'integer',
        Rule::exists('exercises', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->keepExerciseId ?? 0)),
      ],
      'rest_seconds' => ['nullable', 'integer', 'min:0', 'max:' . RoutineExercise::REST_MAX],
      'notes' => ['nullable', 'string', 'max:' . RoutineExercise::NOTES_MAX],
      'sets' => ['required', 'array', 'min:1', 'max:' . RoutineExercise::MAX_SETS],
      'sets.*.reps' => ['nullable', 'integer', 'min:1', 'max:1000'],
      'sets.*.weight' => ['nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,2'],
    ] + SetEntries::durationRules('sets.*') + [
      'sets.*.distance' => ['nullable', 'integer', 'min:1', 'max:100000'],
    ];
  }

  protected function messages(): array
  {
    return [
      'exercise_id.required' => 'Choose an exercise.',
      'exercise_id.exists' => 'Choose an active exercise.',
      'sets.*.reps.*' => 'Whole number, 1–1000.',
      'sets.*.weight.*' => '0–2000 lb, up to 2 decimals.',
      'sets.*.distance.*' => 'Whole metres, 1–100,000.',
      'sets.*.duration_min.*' => 'Whole minutes, 0–' . Duration::MINUTES_MAX . '.',
      'sets.*.duration_sec.*' => 'Seconds, 0–59.',
      'sets.max' => 'At most ' . RoutineExercise::MAX_SETS . ' sets.',
    ];
  }

  /**
   * Validated values: ['exercise_id', 'rest_seconds', 'notes', 'sets' => [[target columns]]].
   */
  public function values(?int $keepExerciseId = null): array
  {
    $this->keepExerciseId = $keepExerciseId;
    $this->sets = array_values($this->sets);
    $data = $this->validate();

    $exercise = Exercise::findOrFail((int) $data['exercise_id']);
    $notes = trim((string) $data['notes']);
    if ($errors = SetEntries::durationErrors($exercise, $data['sets'], 'form')) {
      throw ValidationException::withMessages($errors);
    }

    $sets = [];
    foreach ($data['sets'] as $row) {
      $sets[] = [
        'target_reps' => $exercise->tracks_reps ? $this->intOrNull($row['reps'] ?? null) : null,
        'target_weight' => $exercise->tracks_weight && ($row['weight'] ?? '') !== '' && $row['weight'] !== null
          ? number_format((float) $row['weight'], 2, '.', '') : null,
        'target_duration_seconds' => $exercise->tracks_duration ? Duration::fromInputs($row['duration_min'] ?? null, $row['duration_sec'] ?? null) : null,
        'target_distance_m' => $exercise->tracks_distance ? $this->intOrNull($row['distance'] ?? null) : null,
      ];
    }

    return [
      'exercise_id' => $exercise->id,
      'rest_seconds' => $this->intOrNull($data['rest_seconds']),
      'notes' => $notes === '' ? null : $notes,
      'sets' => $sets,
    ];
  }

  private function intOrNull($value): ?int
  {
    return ($value === null || $value === '') ? null : (int) $value;
  }
}
