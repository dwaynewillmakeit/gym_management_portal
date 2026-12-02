<?php

namespace App\Livewire\Membership;

use App\Actions\Memberships\CancelMembership;
use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\PaymentRecord;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Membership details, with the cancel dialog. */
class Show extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $membershipId;

  public string $cancellationReason = '';

  public function mount(Membership $membership): void
  {
    $this->authorize('view', $membership);
    $this->membershipId = $membership->id;
  }

  public function render()
  {
    $membership = $this->membership()->load(['client', 'plan', 'payment.creator', 'creator', 'canceller']);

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
    ])->extends('layouts.app');
  }

  public function cancel(CancelMembership $cancel)
  {
    $membership = $this->membership();
    $this->authorize('cancel', $membership);

    $cancel->handle(auth()->user(), $membership, $this->cancellationReason);

    session()->flash('success', 'Membership cancelled. The payment record was kept; no refund was made.');

    return redirect()->route('memberships.show', ['membership' => $membership->id]);
  }

  private function membership(): Membership
  {
    return Membership::findOrFail($this->membershipId);
  }
}
