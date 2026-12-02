<?php

namespace App\Livewire\Forms;

use App\Models\TrainingGroup;
use Illuminate\Validation\Rule;
use Livewire\Form;

/** Training group fields. The active flag is changed with Deactivate / Reactivate. */
class TrainingGroupForm extends Form
{
  public const CAPACITY_MAX = 500;

  /** Not public properties, so the browser can never change them. */
  protected ?int $ignoreId = null;
  protected int $currentMembers = 0;

  public string $name = '';
  public string $description = '';
  public string $capacity = '';

  public function setGroup(TrainingGroup $group): void
  {
    $this->reset();
    $this->name = $group->name;
    $this->description = (string) $group->description;
    $this->capacity = $group->capacity === null ? '' : (string) $group->capacity;
  }

  protected function rules(): array
  {
    return [
      'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('training_groups', 'name')->ignore($this->ignoreId)],
      'description' => ['nullable', 'string', 'max:1000'],
      // Can't be lowered below the members already in the group (C37).
      'capacity' => ['nullable', 'integer', 'min:' . max(1, $this->currentMembers), 'max:' . self::CAPACITY_MAX],
    ];
  }

  protected function messages(): array
  {
    return [
      'capacity.min' => $this->currentMembers > 1
        ? "The group already has {$this->currentMembers} members, so the capacity can't be lower."
        : 'The capacity must be at least 1.',
    ];
  }

  /** Validated values ready for the model. */
  public function values(?int $groupId = null, int $currentMembers = 0): array
  {
    $this->ignoreId = $groupId;
    $this->currentMembers = $currentMembers;
    $data = $this->validate();

    $description = trim((string) $data['description']);

    return [
      'name' => trim($data['name']),
      'description' => $description === '' ? null : $description,
      'capacity' => ($data['capacity'] ?? '') === '' || $data['capacity'] === null ? null : (int) $data['capacity'],
    ];
  }
}
