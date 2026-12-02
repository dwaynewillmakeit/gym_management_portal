<?php

namespace App\Livewire\Forms;

use App\Models\Routine;
use Illuminate\Validation\Rule;
use Livewire\Form;

/** Routine name and description (C42, R35). Names are unique per owner. */
class RoutineForm extends Form
{
  public const DESCRIPTION_MAX = 2000;

  /** Not public properties, so the browser can never change them. */
  protected ?int $ignoreId = null;
  protected ?int $ownerId = null;

  public string $name = '';
  public string $description = '';

  public function setRoutine(Routine $routine): void
  {
    $this->reset();
    $this->name = $routine->name;
    $this->description = (string) $routine->description;
  }

  protected function rules(): array
  {
    return [
      'name' => [
        'required', 'string', 'min:2', 'max:150',
        Rule::unique('routines', 'name')->where('owner_id', $this->ownerId)->ignore($this->ignoreId),
      ],
      'description' => ['nullable', 'string', 'max:' . self::DESCRIPTION_MAX],
    ];
  }

  protected function messages(): array
  {
    return [
      'name.unique' => 'There is already a routine with this name.',
    ];
  }

  public function values(int $ownerId, ?int $routineId = null): array
  {
    $this->ownerId = $ownerId;
    $this->ignoreId = $routineId;
    $this->name = trim($this->name);
    $data = $this->validate();
    $description = trim((string) $data['description']);

    return [
      'name' => $data['name'],
      'description' => $description === '' ? null : $description,
    ];
  }
}
