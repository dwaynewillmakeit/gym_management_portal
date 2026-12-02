<?php

namespace App\Livewire\Finance;

use App\Livewire\Forms\FinanceCategoryForm;
use App\Models\FinanceCategory;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Income and expense categories: add, rename, activate/deactivate. Never
 * deleted, and the type can't change once entries use the category.
 */
class Categories extends Component
{
  use AuthorizesRequests;

  /** '' (both), 'income' or 'expense'. */
  public string $typeFilter = '';

  #[Locked]
  public ?int $categoryId = null;

  public FinanceCategoryForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', FinanceCategory::class);
  }

  public function render()
  {
    $categories = FinanceCategory::query()
      ->withCount('transactions')
      ->when(in_array($this->typeFilter, ['income', 'expense'], true), fn ($q) => $q->where('type', $this->typeFilter))
      ->orderBy('type')
      ->orderByDesc('is_active')
      ->orderBy('name')
      ->get()
      ->groupBy(fn ($c) => $c->type->value);

    return view('livewire.finance.categories', [
      'groups' => $categories,
      'typeLocked' => $this->categoryId
        ? FinanceCategory::whereKey($this->categoryId)->has('transactions')->exists()
        : false,
    ])->extends('layouts.app');
  }

  public function openAddEditModal($id = null, $type = null): void
  {
    $this->resetValidation();

    if ($id) {
      $category = FinanceCategory::findOrFail($id);
      $this->authorize('update', $category);

      $this->categoryId = $category->id;
      $this->form->setCategory($category);
    } else {
      $this->authorize('create', FinanceCategory::class);

      $this->categoryId = null;
      $this->form->reset();
      if (in_array($type, ['income', 'expense'], true)) {
        $this->form->type = $type;
      }
    }
  }

  public function save()
  {
    if ($this->categoryId) {
      $category = FinanceCategory::withCount('transactions')->findOrFail($this->categoryId);
      $this->authorize('update', $category);
    } else {
      $category = new FinanceCategory();
      $this->authorize('create', FinanceCategory::class);
    }

    $values = $this->form->values($this->categoryId);

    if ($category->exists && $category->transactions_count > 0 && $values['type'] !== $category->type->value) {
      $this->addError('form.type', 'This category already has entries, so its type cannot change.');

      return null;
    }

    unset($category->transactions_count);
    $category->forceFill($values);
    $category->save();

    session()->flash('success', 'Category saved');

    return redirect()->route('finance.categories');
  }

  public function setActive($id, bool $active)
  {
    $category = FinanceCategory::findOrFail($id);
    $this->authorize('update', $category);

    $category->is_active = $active;
    $category->save();

    session()->flash('success', $active
      ? "{$category->name} is active again."
      : "{$category->name} is inactive. Existing entries keep it; it can no longer be chosen for new entries.");

    return redirect()->route('finance.categories');
  }
}
