<?php

namespace App\Livewire\Forms;

use App\Enums\ExerciseListType;
use App\Models\Exercise;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * Exercise fields (decisions C38–C40). List entries must be active and of the
 * right list, except that an existing exercise may keep an entry that was
 * deactivated later. The active flag is changed with Deactivate / Reactivate.
 */
class ExerciseForm extends Form
{
  public const INSTRUCTIONS_MAX = 5000;

  /** Not public properties, so the browser can never change them. */
  protected ?int $ignoreId = null;
  protected array $keep = [];

  public string $name = '';
  public string $category_id = '';
  public string $muscle_group_id = '';
  public string $equipment_id = '';
  public string $instructions = '';
  public bool $tracks_reps = false;
  public bool $tracks_weight = false;
  public bool $tracks_duration = false;
  public bool $tracks_distance = false;

  public function setExercise(Exercise $exercise): void
  {
    $this->reset();
    $this->name = $exercise->name;
    $this->category_id = (string) $exercise->category_id;
    $this->muscle_group_id = (string) $exercise->muscle_group_id;
    $this->equipment_id = (string) $exercise->equipment_id;
    $this->instructions = (string) $exercise->instructions;
    foreach (array_keys(Exercise::MEASURES) as $column) {
      $this->{$column} = (bool) $exercise->{$column};
    }
  }

  protected function rules(): array
  {
    return [
      'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('exercises', 'name')->ignore($this->ignoreId)],
      'category_id' => ['required', 'integer', $this->listRule(ExerciseListType::Category)],
      'muscle_group_id' => ['nullable', 'integer', $this->listRule(ExerciseListType::MuscleGroup)],
      'equipment_id' => ['nullable', 'integer', $this->listRule(ExerciseListType::Equipment)],
      'instructions' => ['nullable', 'string', 'max:' . self::INSTRUCTIONS_MAX],
      'tracks_reps' => ['boolean'],
      'tracks_weight' => ['boolean'],
      'tracks_duration' => ['boolean'],
      'tracks_distance' => ['boolean'],
    ];
  }

  protected function messages(): array
  {
    return [
      'name.unique' => 'There is already an exercise with this name.',
      'category_id.required' => 'Choose a category.',
      'category_id.exists' => 'Choose an active category.',
      'muscle_group_id.exists' => 'Choose an active muscle group.',
      'equipment_id.exists' => 'Choose active equipment.',
    ];
  }

  /** Validated values ready for the model. $keep: entry ids the exercise already uses. */
  public function values(?int $exerciseId = null, array $keep = []): array
  {
    $this->ignoreId = $exerciseId;
    $this->keep = array_values(array_filter(array_map('intval', $keep)));
    $this->name = trim($this->name);
    $measuresMessage = 'Tick at least one thing to record: reps, weight, duration or distance.';
    $noMeasure = ! ($this->tracks_reps || $this->tracks_weight || $this->tracks_duration || $this->tracks_distance);

    try {
      $data = $this->validate();
    } catch (ValidationException $e) {
      // Show the measures message together with the other errors.
      if ($noMeasure) {
        $e->validator->errors()->add('form.measures', $measuresMessage);
      }
      throw $e;
    }

    if ($noMeasure) {
      throw ValidationException::withMessages(['form.measures' => $measuresMessage]);
    }

    $instructions = trim((string) $data['instructions']);
    $values = [
      'name' => $data['name'],
      'category_id' => (int) $data['category_id'],
      'muscle_group_id' => $this->idOrNull($data['muscle_group_id']),
      'equipment_id' => $this->idOrNull($data['equipment_id']),
      'instructions' => $instructions === '' ? null : $instructions,
    ];
    foreach (array_keys(Exercise::MEASURES) as $column) {
      $values[$column] = (bool) $data[$column];
    }

    return $values;
  }

  private function listRule(ExerciseListType $type)
  {
    return Rule::exists('exercise_list_items', 'id')
      ->where('type', $type->value)
      ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $this->keep ?: [0]));
  }

  private function idOrNull($value): ?int
  {
    return ($value === null || $value === '') ? null : (int) $value;
  }
}
