<?php

namespace App\Http\Livewire\Payment;

use App\Models\PaymentRecord;
use Livewire\Component;
use Livewire\WithPagination;

class All extends Component
{
  use WithPagination;

  protected string $paginationTheme = 'bootstrap';

  public function render()
  {
    $paymentRecords = auth()->user()->can('viewAny', PaymentRecord::class)
      ? PaymentRecord::with('client')
        ->orderBy('date_paid', 'desc')
        ->paginate(10, ['*'], 'paymentRecordPage')
      : null;

    return view('livewire.payment.all', ['paymentRecords' => $paymentRecords]);
  }
}
