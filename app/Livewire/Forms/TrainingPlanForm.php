<?php

namespace App\Livewire\Forms;

use App\Models\TrainingPlan;
use App\Support\BusinessDate;
use Livewire\Form;

/** Plan name, dates and notes (C48, R37). The start may be in the future. */
class TrainingPlanForm extends Form
{
  public string $name = '';
  public string $starts_on = '';
  public string $ends_on = '';
  public string $notes = '';

  public function setPlan(TrainingPlan $plan): void
  {
    $this->reset();
    $this->name = $plan->name;
    $this->starts_on = $plan->starts_on->format('Y-m-d');
    $this->ends_on = $plan->ends_on?->format('Y-m-d') ?? '';
    $this->notes = (string) $plan->notes;
  }

  public function setDefaults(): void
  {
    $this->reset();
    $this->starts_on = BusinessDate::today()->format('Y-m-d');
  }

  protected function rules(): array
  {
    return [
      'name' => ['required', 'string', 'min:2', 'max:150'],
      'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
      'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
      'notes' => ['nullable', 'string', 'max:' . TrainingPlan::NOTES_MAX],
    ];
  }

  protected function messages(): array
  {
    return [
      'starts_on.after_or_equal' => 'The start date must be on or after 2000-01-01.',
      'ends_on.after_or_equal' => 'The end date can\'t be before the start date.',
    ];
  }

  public function values(): array
  {
    $this->name = trim($this->name);
    $data = $this->validate();
    $notes = trim((string) $data['notes']);

    return [
      'name' => $data['name'],
      'starts_on' => BusinessDate::parse($data['starts_on']),
      'ends_on' => $data['ends_on'] ? BusinessDate::parse($data['ends_on']) : null,
      'notes' => $notes === '' ? null : $notes,
    ];
  }
}
