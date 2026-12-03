<?php

namespace App\Livewire\Forms;

use App\Enums\FinanceType;
use App\Models\FinanceTransaction;
use App\Support\BusinessDate;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * An other-income or expense entry. The type is never a form field: the
 * component passes it in, so the browser can't turn an expense into income.
 */
class FinanceTransactionForm extends Form
{
  public const EARLIEST_DATE = '2000-01-01';

  protected FinanceType $type = FinanceType::Expense;

  /** Category an edited entry already has; it stays valid even if deactivated since. */
  protected ?int $keepCategoryId = null;

  /** Payment method an edited entry already has; it stays valid even if deactivated since (R57). */
  protected ?string $keepMethod = null;

  public string $finance_category_id = '';
  public string $occurred_on = '';
  public string $amount = '';
  public string $method = 'cash';
  public string $party = '';
  public string $reference = '';
  public string $description = '';
  public string $notes = '';

  public function setTransaction(FinanceTransaction $transaction): void
  {
    $this->finance_category_id = (string) $transaction->finance_category_id;
    $this->occurred_on = $transaction->occurred_on->format('Y-m-d');
    $this->amount = (string) $transaction->amount;
    $this->method = (string) $transaction->method;
    $this->party = (string) $transaction->party;
    $this->reference = (string) $transaction->reference;
    $this->description = $transaction->description;
    $this->notes = (string) $transaction->notes;
  }

  public function resetForNew(): void
  {
    $this->reset();
    $this->occurred_on = BusinessDate::today()->format('Y-m-d');
  }

  protected function rules(): array
  {
    $keep = $this->keepCategoryId;

    return [
      'finance_category_id' => ['required', 'integer', Rule::exists('finance_categories', 'id')
        ->where('type', $this->type->value)
        ->where(fn ($q) => $keep ? $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $keep)) : $q->where('is_active', true))],
      'occurred_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . self::EARLIEST_DATE,
        'before_or_equal:' . BusinessDate::today()->format('Y-m-d')],
      'amount' => ['required', function ($attribute, $value, $fail) {
        if (! Money::isValid($value) || Money::toCents($value) <= 0) {
          $fail('The amount must be greater than zero with at most two decimals.');
        }
      }],
      'method' => ['required', Rule::in(array_filter(array_merge(array_keys(config('gym.payment_methods')), [$this->keepMethod])))],
      'party' => ['nullable', 'string', 'max:150'],
      'reference' => ['nullable', 'string', 'max:100'],
      'description' => ['required', 'string', 'min:2', 'max:255'],
      'notes' => ['nullable', 'string', 'max:2000'],
    ];
  }

  protected function messages(): array
  {
    return [
      'finance_category_id.required' => 'Choose a category.',
      'finance_category_id.exists' => 'Choose an active category from the list.',
      'occurred_on.before_or_equal' => 'The date cannot be in the future.',
      'occurred_on.after_or_equal' => 'The date must be on or after 1 Jan 2000.',
    ];
  }

  protected function validationAttributes(): array
  {
    return ['occurred_on' => 'date', 'party' => strtolower($this->type->partyLabel())];
  }

  /** Validated values ready for the model. */
  public function values(FinanceType $type, ?int $keepCategoryId = null, ?string $keepMethod = null): array
  {
    $this->type = $type;
    $this->keepCategoryId = $keepCategoryId;
    $this->keepMethod = $keepMethod;
    foreach (['amount', 'party', 'reference', 'description', 'notes'] as $field) {
      $this->{$field} = trim($this->{$field});
    }

    $data = $this->validate();
    $blankToNull = fn (string $v) => $v === '' ? null : $v;

    return [
      'finance_category_id' => (int) $data['finance_category_id'],
      'occurred_on' => $data['occurred_on'],
      'amount' => Money::fromCents(Money::toCents($data['amount'])),
      'method' => $data['method'],
      'party' => $blankToNull((string) $data['party']),
      'reference' => $blankToNull((string) $data['reference']),
      'description' => $data['description'],
      'notes' => $blankToNull((string) $data['notes']),
    ];
  }
}
