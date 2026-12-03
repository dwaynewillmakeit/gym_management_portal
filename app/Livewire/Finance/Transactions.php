<?php

namespace App\Livewire\Finance;

use App\Enums\FinanceType;
use App\Livewire\Forms\FinanceTransactionForm;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\BusinessDate;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Shared list + add/edit/delete screen for other income and expenses.
 * Subclasses only say which type they handle; every query is scoped to that
 * type, so an expense can never be opened through the income screen.
 */
abstract class Transactions extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  abstract protected function type(): FinanceType;

  abstract protected function routeName(): string;

  #[Url(as: 'from')]
  public string $from = '';

  #[Url(as: 'to')]
  public string $to = '';

  #[Url(as: 'category', except: '')]
  public string $categoryFilter = '';

  #[Url(as: 'method', except: '')]
  public string $methodFilter = '';

  #[Url(as: 'q', except: '')]
  public string $search = '';

  /** The entry open in the modal, or null when adding one. */
  #[Locked]
  public ?int $transactionId = null;

  public FinanceTransactionForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', [FinanceTransaction::class, $this->type()]);

    $today = BusinessDate::today();
    if (! BusinessDate::isValid($this->from)) {
      $this->from = $today->startOfMonth()->format('Y-m-d');
    }
    if (! BusinessDate::isValid($this->to)) {
      $this->to = $today->format('Y-m-d');
    }
    $this->form->resetForNew();
  }

  public function updating($property): void
  {
    if (in_array($property, ['from', 'to', 'categoryFilter', 'methodFilter', 'search'], true)) {
      $this->resetPage('entryPage');
    }
  }

  public function clearFilters(): void
  {
    $today = BusinessDate::today();
    $this->from = $today->startOfMonth()->format('Y-m-d');
    $this->to = $today->format('Y-m-d');
    $this->categoryFilter = '';
    $this->methodFilter = '';
    $this->search = '';
    $this->resetPage('entryPage');
  }

  public function render()
  {
    $type = $this->type();
    $rangeError = null;
    $from = BusinessDate::isValid($this->from) ? $this->from : null;
    $to = BusinessDate::isValid($this->to) ? $this->to : null;
    if (($this->from !== '' && ! $from) || ($this->to !== '' && ! $to)) {
      $rangeError = 'Enter valid dates.';
    } elseif ($from && $to && $from > $to) {
      $rangeError = 'The start date is after the end date, so nothing matches.';
    }

    $query = $this->filteredQuery($from, $to);

    return view('livewire.finance.transactions', [
      'type' => $type,
      'routeName' => $this->routeName(),
      'entries' => (clone $query)->with('category:id,name,is_active', 'creator:id,name')
        ->orderByDesc('occurred_on')->orderByDesc('id')
        ->paginate(15, ['*'], 'entryPage'),
      'totalCents' => Money::sumToCents((clone $query)->sum('amount')),
      'rangeError' => $rangeError,
      'categories' => FinanceCategory::ofType($type)->orderByDesc('is_active')->orderBy('name')->get(['id', 'name', 'is_active']),
      // Filter offers every method ever used; the form offers active ones plus the edited entry's own (R57).
      'filterMethods' => config('gym.payment_method_labels'),
      'methods' => $this->formMethods(),
      'canCreate' => auth()->user()->can('create', [FinanceTransaction::class, $type]),
      'canManageCategories' => auth()->user()->can('viewAny', FinanceCategory::class),
      'filtered' => $this->categoryFilter !== '' || $this->methodFilter !== '' || $this->search !== '',
    ])->extends('layouts.app');
  }

  private function filteredQuery(?string $from, ?string $to): Builder
  {
    return FinanceTransaction::query()
      ->ofType($this->type())
      ->when($from, fn ($q) => $q->where('occurred_on', '>=', $from))
      ->when($to, fn ($q) => $q->where('occurred_on', '<=', $to))
      ->when($this->categoryFilter !== '', fn ($q) => $q->where('finance_category_id', (int) $this->categoryFilter))
      ->when($this->methodFilter !== '', fn ($q) => $q->where('method', $this->methodFilter))
      ->when(trim($this->search) !== '', function ($q) {
        $term = '%' . trim($this->search) . '%';
        $q->where(fn ($q) => $q->where('description', 'like', $term)
          ->orWhere('party', 'like', $term)
          ->orWhere('reference', 'like', $term));
      });
  }

  private function formMethods(): array
  {
    $methods = config('gym.payment_methods');
    $current = $this->form->method;
    if ($this->transactionId && $current !== '' && ! isset($methods[$current])) {
      $methods[$current] = (config('gym.payment_method_labels')[$current] ?? $current) . ' (inactive)';
    }

    return $methods;
  }

  private function findEntry($id): FinanceTransaction
  {
    return FinanceTransaction::ofType($this->type())->findOrFail($id);
  }

  public function openAddEditModal($id = null): void
  {
    $this->resetValidation();

    if ($id) {
      $entry = $this->findEntry($id);
      $this->authorize('update', $entry);

      $this->transactionId = $entry->id;
      $this->form->setTransaction($entry);
    } else {
      $this->authorize('create', [FinanceTransaction::class, $this->type()]);

      $this->transactionId = null;
      $this->form->resetForNew();
    }
  }

  public function save()
  {
    if ($this->transactionId) {
      $entry = $this->findEntry($this->transactionId);
      $this->authorize('update', $entry);
      $values = $this->form->values($this->type(), $entry->finance_category_id, $entry->method);
    } else {
      $this->authorize('create', [FinanceTransaction::class, $this->type()]);
      $entry = new FinanceTransaction();
      $entry->type = $this->type();
      $values = $this->form->values($this->type());
    }

    $entry->forceFill($values);
    $entry->save();

    session()->flash('success', $this->type()->label() . ' entry saved');

    return redirect()->route($this->routeName(), $this->filterParams());
  }

  public function delete($id)
  {
    $entry = $this->findEntry($id);
    $this->authorize('delete', $entry);

    $entry->delete();

    session()->flash('success', $this->type()->label() . ' entry deleted');

    return redirect()->route($this->routeName(), $this->filterParams());
  }

  private function filterParams(): array
  {
    return array_filter([
      'from' => $this->from,
      'to' => $this->to,
      'category' => $this->categoryFilter,
      'method' => $this->methodFilter,
      'q' => $this->search,
    ], fn ($v) => $v !== '');
  }
}
