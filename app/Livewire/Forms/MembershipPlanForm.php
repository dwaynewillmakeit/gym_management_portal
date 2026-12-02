<?php

namespace App\Livewire\Forms;

use App\Models\MembershipPlan;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Form;

class MembershipPlanForm extends Form
{
  public const FIELDS = ['name', 'description', 'duration_unit', 'duration_value', 'price', 'expiry_warning_days', 'is_active'];

  /** Not a public property, so the browser can never change it. */
  protected ?int $ignoreId = null;

  public string $name = '';
  public string $description = '';
  public string $duration_unit = 'month';
  public string $duration_value = '1';
  public string $price = '';
  public string $expiry_warning_days = '7';
  public bool $is_active = true;

  public function setPlan(MembershipPlan $plan): void
  {
    $this->name = $plan->name;
    $this->description = (string) $plan->description;
    $this->duration_unit = $plan->duration_unit;
    $this->duration_value = (string) $plan->duration_value;
    $this->price = (string) $plan->price;
    $this->expiry_warning_days = (string) $plan->expiry_warning_days;
    $this->is_active = $plan->is_active;
  }

  protected function rules(): array
  {
    return [
      'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('membership_plans', 'name')->ignore($this->ignoreId)],
      'description' => ['nullable', 'string', 'max:1000'],
      'duration_unit' => ['required', Rule::in(MembershipPlan::UNITS)],
      'duration_value' => ['required', 'integer', 'min:1', 'max:365'],
      'price' => ['required', function ($attribute, $value, $fail) {
        if (! Money::isValid($value) || Money::toCents($value) <= 0) {
          $fail('The price must be an amount greater than zero with at most two decimals.');
        }
      }],
      'expiry_warning_days' => ['required', 'integer', 'min:0', 'max:60'],
      'is_active' => ['boolean'],
    ];
  }

  /** Validated values ready for the model. */
  public function values(?int $planId = null): array
  {
    $this->ignoreId = $planId;
    $data = $this->validate();

    return [
      'name' => trim($data['name']),
      'description' => $data['description'] !== '' ? $data['description'] : null,
      'duration_unit' => $data['duration_unit'],
      'duration_value' => (int) $data['duration_value'],
      'price' => Money::fromCents(Money::toCents($data['price'])),
      'expiry_warning_days' => (int) $data['expiry_warning_days'],
      'is_active' => (bool) $data['is_active'],
    ];
  }
}
