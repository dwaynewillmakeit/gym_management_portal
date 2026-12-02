<?php

namespace App\Livewire\Forms;

use App\Enums\FinanceType;
use App\Models\FinanceCategory;
use Illuminate\Validation\Rule;
use Livewire\Form;

class FinanceCategoryForm extends Form
{
  /** Not public, so the browser can never change it. */
  protected ?int $ignoreId = null;

  public string $type = 'expense';
  public string $name = '';
  public bool $is_active = true;

  public function setCategory(FinanceCategory $category): void
  {
    $this->type = $category->type->value;
    $this->name = $category->name;
    $this->is_active = $category->is_active;
  }

  protected function rules(): array
  {
    return [
      'type' => ['required', Rule::enum(FinanceType::class)],
      'name' => [
        'required', 'string', 'min:2', 'max:100',
        Rule::unique('finance_categories', 'name')->where('type', $this->type)->ignore($this->ignoreId),
      ],
      'is_active' => ['boolean'],
    ];
  }

  protected function messages(): array
  {
    return ['name.unique' => 'There is already a category with this name for this type.'];
  }

  /** Validated values ready for the model. */
  public function values(?int $categoryId = null): array
  {
    $this->ignoreId = $categoryId;
    $this->name = trim($this->name);
    $data = $this->validate();

    return [
      'type' => $data['type'],
      'name' => $data['name'],
      'is_active' => (bool) $data['is_active'],
    ];
  }
}
