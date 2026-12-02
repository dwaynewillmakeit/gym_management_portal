<?php

namespace App\Livewire\Forms;

use Livewire\Form;

/**
 * Fields of the purchase / renewal screen. Business validation happens in
 * App\Actions\Memberships\PurchaseMembership, which reports errors under
 * these "form.*" keys.
 */
class MembershipPurchaseForm extends Form
{
  public string $plan_id = '';
  public string $start_date = '';
  public string $end_date = '';
  public string $agreed_price = '';
  public string $override_reason = '';
  public string $amount_received = '';
  public string $date_paid = '';
  public string $method = 'cash';
  public string $reference = '';
  public string $notes = '';

  public function payload(string $idempotencyKey): array
  {
    return [
      'start_date' => $this->start_date,
      'end_date' => $this->end_date,
      'agreed_price' => $this->agreed_price,
      'override_reason' => $this->override_reason,
      'amount_received' => $this->amount_received,
      'date_paid' => $this->date_paid,
      'method' => $this->method,
      'reference' => $this->reference,
      'notes' => $this->notes,
      'idempotency_key' => $idempotencyKey,
    ];
  }
}
