<?php

namespace App\Livewire\Client;

use App\Livewire\Forms\PaymentForm;
use App\Models\Client;
use App\Models\PaymentRecord;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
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

  /** The payment open in the modal, or null when recording a new one. */
  #[Locked]
  public ?int $paymentRecordId = null;

  public PaymentForm $form;

  public function mount(Client $client): void
  {
    $this->client = $client;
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
      $paymentRecord = $this->findPayment($paymentRecordId);
      $this->authorize('update', $paymentRecord);

      $this->paymentRecordId = $paymentRecord->id;
      $this->form->setPaymentRecord($paymentRecord);
    } else {
      $this->authorize('create', PaymentRecord::class);

      $this->paymentRecordId = null;
      $this->form->reset();
    }
  }

  public function closeAddEditPaymentModal(): void
  {
    $this->resetValidation();
  }

  public function savePaymentRecord()
  {
    if ($this->paymentRecordId) {
      $paymentRecord = $this->findPayment($this->paymentRecordId);
      $this->authorize('update', $paymentRecord);
    } else {
      $paymentRecord = new PaymentRecord();
      $this->authorize('create', PaymentRecord::class);
    }

    $this->form->validate();

    $paymentRecord->forceFill($this->form->only(PaymentForm::FIELDS));
    $paymentRecord->client_id = $this->client->id;
    $paymentRecord->save();

    session()->flash('success', 'Payment Record Saved');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  private function findPayment($id): PaymentRecord
  {
    return $this->client->paymentRecords()->findOrFail($id);
  }
}
