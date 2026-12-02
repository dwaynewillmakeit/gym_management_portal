<?php

namespace App\Livewire\Forms;

use App\Models\ProgressReport;
use Livewire\Form;

class ProgressReportForm extends Form
{
  public const FIELDS = ['date', 'weight', 'waist', 'thigh', 'leg', 'arm', 'bust'];

  public string $date = '';
  public string $weight = '';
  public string $waist = '';
  public string $thigh = '';
  public string $leg = '';
  public string $arm = '';
  public string $bust = '';

  public function setProgressReport(ProgressReport $progressReport): void
  {
    foreach (self::FIELDS as $field) {
      $value = $progressReport->getAttribute($field);
      $this->{$field} = $value === null ? '' : (string) $value;
    }
  }

  protected function rules(): array
  {
    return [
      'date' => 'required|date',
      'weight' => 'required',
      'waist' => 'required',
      'thigh' => 'required',
      'leg' => 'required',
      'arm' => 'required',
      'bust' => 'required',
    ];
  }
}
