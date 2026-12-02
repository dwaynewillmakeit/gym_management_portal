<?php

namespace App\Livewire\Forms;

use App\Models\PaymentRecord;
use Livewire\Form;

class PaymentForm extends Form
{
  public const FIELDS = ['date_paid', 'period_start', 'period_end', 'amount'];

  public string $date_paid = '';
  public string $period_start = '';
  public string $period_end = '';
  public string $amount = '';

  public function setPaymentRecord(PaymentRecord $paymentRecord): void
  {
    foreach (self::FIELDS as $field) {
      $value = $paymentRecord->getAttribute($field);
      $this->{$field} = $value === null ? '' : (string) $value;
    }
  }

  protected function rules(): array
  {
    return [
      'date_paid' => 'required|date',
      'period_start' => 'required|date',
      'period_end' => 'required|date|after_or_equal:period_start',
      'amount' => 'required|numeric|gt:0',
    ];
  }

  protected function messages(): array
  {
    return [
      'period_end.after_or_equal' => 'The period end must be on or after the period start.',
      'amount.gt' => 'The amount must be greater than zero.',
    ];
  }
}
