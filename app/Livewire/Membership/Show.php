<?php

namespace App\Livewire\Membership;

use App\Actions\Memberships\CancelMembership;
use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Support\BusinessDate;
use App\Support\Money;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Membership details, with the cancel dialog (optionally with a refund, C66). */
class Show extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $membershipId;

  public string $cancellationReason = '';

  /** Refund while cancelling (C66). */
  public bool $refund = false;
  public string $refundAmount = '';
  public string $refundedOn = '';
  public string $refundMethod = '';
  public string $refundReference = '';

  public function mount(Membership $membership): void
  {
    $this->authorize('view', $membership);
    $this->membershipId = $membership->id;
  }

  public function render()
  {
    $membership = $this->membership()->load(['client', 'plan', 'payment.creator', 'creator', 'canceller', 'refund.creator']);

    $history = Membership::where('client_id', $membership->client_id)
      ->orderByDesc('start_date')
      ->limit(20)
      ->get();

    return view('livewire.membership.show', [
      'membership' => $membership,
      'status' => $membership->status(),
      'history' => $history,
      'canViewPayment' => auth()->user()->can('viewAny', PaymentRecord::class),
      'canCancel' => auth()->user()->can('cancel', $membership)
        && in_array($membership->status(), [MembershipStatus::Active, MembershipStatus::Upcoming], true),
      'canRenew' => auth()->user()->can('renew', [Membership::class, $membership->client]),
      'canRefund' => auth()->user()->can('refund', $membership)
        && $membership->payment && ! $membership->payment->trashed() && ! $membership->refund,
      'paymentMethods' => config('gym.payment_methods'),
      'today' => BusinessDate::today()->format('Y-m-d'),
      // MVP 14: receipt PDF, emailed receipt and expiry reminder.
      'canReceipt' => $membership->hasReceipt() && auth()->user()->can('viewReceipt', $membership),
      'canEmailReceipt' => $membership->hasReceipt() && auth()->user()->can('send',[\App\Models\ClientMessage::class, $membership->client, 'receipt', $membership]),
      'canRemind' => $membership->status() === MembershipStatus::Active
        && auth()->user()->can('send', [\App\Models\ClientMessage::class, $membership->client, 'reminder', $membership]),
      'lastReminder' => auth()->user()->can('viewAny', \App\Models\ClientMessage::class)
        ? \App\Models\ClientMessage::where('membership_id', $membership->id)->where('type', 'reminder')
          ->whereIn('status', [\App\Models\ClientMessage::STATUS_SENT, \App\Models\ClientMessage::STATUS_OPENED])->latest()->latest('id')->first()
        : null,
    ])->extends('layouts.app');
  }

  /** Ticking "Refund" starts from a full refund dated today. */
  public function updatedRefund($value): void
  {
    if ($value && $this->refundAmount === '') {
      $payment = $this->membership()->payment;
      $this->refundAmount = $payment ? Money::fromCents(Money::sumToCents($payment->amount)) : '';
      $this->refundedOn = BusinessDate::today()->format('Y-m-d');
      $this->refundMethod = (string) ($payment?->method ?? '');
    }
  }

  public function cancel(CancelMembership $cancel)
  {
    $membership = $this->membership();
    $this->authorize('cancel', $membership);

    $refund = null;
    if ($this->refund) {
      $this->authorize('refund', $membership);
      $this->validate([
        'refundAmount' => ['required', 'string', 'max:12'],
        'refundedOn' => ['required', 'date_format:Y-m-d'],
        'refundMethod' => ['nullable', 'string', 'max:20'],
        'refundReference' => ['nullable', 'string', 'max:' . MembershipRefund::REFERENCE_MAX],
      ], [
        'refundAmount.required' => 'Enter the amount refunded.',
        'refundedOn.*' => 'Enter the refund date.',
      ]);
      $refund = [
        'amount' => trim($this->refundAmount),
        'refunded_on' => $this->refundedOn,
        'method' => $this->refundMethod === '' ? null : $this->refundMethod,
        'reference' => $this->refundReference,
      ];
    }

    $cancel->handle(auth()->user(), $membership, $this->cancellationReason, $refund);

    session()->flash('success', $refund
      ? 'Membership cancelled and a refund of ' . Money::format($refund['amount']) . ' recorded.'
      : 'Membership cancelled. The payment record was kept; no refund was made.');

    return redirect()->route('memberships.show', ['membership' => $membership->id]);
  }

  private function membership(): Membership
  {
    return Membership::findOrFail($this->membershipId);
  }
}
