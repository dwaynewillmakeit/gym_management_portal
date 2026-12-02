<?php

namespace App\Livewire\Finance;

use App\Enums\FinanceType;

/** Other income. Membership payments are recorded through memberships, not here. */
class Income extends Transactions
{
  protected function type(): FinanceType
  {
    return FinanceType::Income;
  }

  protected function routeName(): string
  {
    return 'finance.income';
  }
}
