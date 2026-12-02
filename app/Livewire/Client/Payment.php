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

  /**
   * Edit an existing legacy payment. New payments are recorded through
   * Purchase / Renew Membership (decision C21), so there is no "add" path here.
   */
  public function openAddEditPaymentModal($paymentRecordId = null): void
  {
    $this->resetValidation();

    if (! $paymentRecordId) {
      abort(403, 'Record payments through Purchase or Renew Membership.');
    }

    $paymentRecord = $this->findEditablePayment($paymentRecordId);

    $this->paymentRecordId = $paymentRecord->id;
    $this->form->setPaymentRecord($paymentRecord);
  }

  public function closeAddEditPaymentModal(): void
  {
    $this->resetValidation();
  }

  public function savePaymentRecord()
  {
    if (! $this->paymentRecordId) {
      abort(403, 'Record payments through Purchase or Renew Membership.');
    }

    $paymentRecord = $this->findEditablePayment($this->paymentRecordId);

    $this->form->validate();

    $paymentRecord->forceFill($this->form->only(PaymentForm::FIELDS));
    $paymentRecord->client_id = $this->client->id;
    $paymentRecord->save();

    session()->flash('success', 'Payment Record Saved');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  /**
   * Loads one of this client's payments for editing. Payments that fund a
   * membership can't be edited here, by anyone (admins included): changing
   * them would break the membership's full-payment record. A correction or
   * refund workflow is deferred (open decision O11).
   */
  private function findEditablePayment($id): PaymentRecord
  {
    $paymentRecord = $this->client->paymentRecords()->findOrFail($id);
    $this->authorize('update', $paymentRecord);

    if ($paymentRecord->isLinkedToMembership()) {
      abort(403, 'This payment belongs to a membership and cannot be changed.');
    }

    return $paymentRecord;
  }
}
