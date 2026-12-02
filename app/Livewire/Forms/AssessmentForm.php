<?php

namespace App\Livewire\Forms;

use App\Models\BodyAssessment;
use App\Support\Assessments\Metrics;
use App\Support\BusinessDate;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/** Fields of the add/edit assessment modal. Units and limits come from Metrics. */
class AssessmentForm extends Form
{
  public string $assessed_on = '';

  /** @var array<string, string> measurement inputs keyed by metric */
  public array $values = [];

  public string $notes = '';

  public function setAssessment(?BodyAssessment $assessment): void
  {
    $this->resetValidation();
    $this->assessed_on = $assessment?->assessed_on?->format('Y-m-d') ?? BusinessDate::today()->format('Y-m-d');
    $this->notes = (string) ($assessment?->notes ?? '');
    $this->values = [];
    foreach (Metrics::keys() as $key) {
      $value = $assessment?->getAttribute($key);
      // "180.50" -> "180.5" so the input shows what staff typed.
      $this->values[$key] = $value === null ? '' : rtrim(rtrim((string) $value, '0'), '.');
    }
  }

  protected function rules(): array
  {
    return [
      'assessed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . BusinessDate::today()->format('Y-m-d')],
      'values' => 'array',
      'notes' => 'nullable|string|max:1000',
    ] + Metrics::rules('values');
  }

  protected function messages(): array
  {
    return ['assessed_on.before_or_equal' => 'The assessment date cannot be in the future.'];
  }

  protected function validationAttributes(): array
  {
    return ['assessed_on' => 'date'] + Metrics::attributes('values');
  }

  /**
   * Validated column values for a BodyAssessment.
   *
   * @throws ValidationException when no measurement is entered
   */
  public function payload(): array
  {
    $this->validate();

    if (! Metrics::hasAnyValue($this->values)) {
      throw ValidationException::withMessages(['form.values' => 'Enter at least one measurement.']);
    }

    return Metrics::normalise($this->values) + [
      'assessed_on' => $this->assessed_on,
      'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
    ];
  }
}
