<?php

namespace App\Livewire\Finance;

use App\Enums\FinanceType;

class Expenses extends Transactions
{
  protected function type(): FinanceType
  {
    return FinanceType::Expense;
  }

  protected function routeName(): string
  {
    return 'finance.expenses';
  }
}
