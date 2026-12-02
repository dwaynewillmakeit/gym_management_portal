<?php

namespace App\Http\Livewire\Client;

use App\Models\Client;
use App\Models\PaymentRecord;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Payments table + add/edit modal, nested in the client profile.
 * Every record is loaded through $this->client so one client's page can never
 * read, change or "move" another client's payments.
 */
class Payment extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;
  public PaymentRecord $paymentRecord;

  protected array $rules = [
    'paymentRecord.date_paid' => 'required|date',
    'paymentRecord.period_start' => 'required|date',
    'paymentRecord.period_end' => 'required|date|after_or_equal:paymentRecord.period_start',
    'paymentRecord.amount' => 'required|numeric|gt:0',
  ];

  protected array $messages = [
    'paymentRecord.period_end.after_or_equal' => 'The period end must be on or after the period start.',
    'paymentRecord.amount.gt' => 'The amount must be greater than zero.',
  ];

  public function mount(Client $client): void
  {
    $this->client = $client;
    $this->paymentRecord = new PaymentRecord();
  }

  public function render()
  {
    $canView = auth()->user()->can('viewAny', PaymentRecord::class);

    $paymentRecords = $canView
      ? $this->client->paymentRecords()
        ->orderBy('date_paid', 'desc')
        ->paginate(10, ['*'], 'paymentRecordPage')
      : null;

    return view('livewire.client.payment', [
      'canView' => $canView,
      'paymentRecords' => $paymentRecords,
    ]);
  }

  public function openAddEditPaymentModal($paymentRecordId = null): void
  {
    $this->resetValidation();

    if ($paymentRecordId) {
      $paymentRecord = $this->client->paymentRecords()->findOrFail($paymentRecordId);
      $this->authorize('update', $paymentRecord);
    } else {
      $paymentRecord = new PaymentRecord();
      $this->authorize('create', PaymentRecord::class);
    }

    $this->paymentRecord = $paymentRecord;
  }

  public function closeAddEditPaymentModal(): void
  {
    $this->resetValidation();
  }

  public function savePaymentRecord()
  {
    if ($this->paymentRecord->exists) {
      $this->authorize('update', $this->paymentRecord);
      abort_unless((int) $this->paymentRecord->client_id === (int) $this->client->id, 404);
    } else {
      $this->authorize('create', PaymentRecord::class);
    }

    $this->validate();

    $this->paymentRecord->client_id = $this->client->id;
    $this->paymentRecord->save();

    session()->flash("success", "Payment Record Saved");

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }
}
