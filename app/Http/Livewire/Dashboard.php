<?php

namespace App\Http\Livewire;

use App\Models\Client;
use App\Models\PaymentRecord;
use Carbon\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
  public int $totalClients = 0;
  public int $totalClientsThisMonth = 0;

  public function mount(): void
  {
    $now = Carbon::now();

    $this->totalClients = Client::count();

    $this->totalClientsThisMonth = Client::whereMonth('start_date', $now->month)
      ->whereYear('start_date', $now->year)->count();
  }

  public function render()
  {
    // Payment figures are passed as view data, not public properties, so they
    // are never serialized into the page for users who may not see them.
    $numberOfPaymentsThisMonth = 0;
    $totalPaymentAmountThisMonth = 0.0;

    if (auth()->user()->can('viewAny', PaymentRecord::class)) {
      $now = Carbon::now();

      $thisMonth = PaymentRecord::whereMonth('date_paid', $now->month)
        ->whereYear('date_paid', $now->year);

      $numberOfPaymentsThisMonth = (clone $thisMonth)->count();
      $totalPaymentAmountThisMonth = (float) (clone $thisMonth)->sum('amount');
    }

    return view('livewire.dashboard', [
      'numberOfPaymentsThisMonth' => $numberOfPaymentsThisMonth,
      'totalPaymentAmountThisMonth' => $totalPaymentAmountThisMonth,
    ]);
  }
}
