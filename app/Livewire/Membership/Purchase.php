<?php

namespace App\Livewire\Membership;

use App\Actions\Memberships\PurchaseMembership;
use App\Livewire\Forms\MembershipPurchaseForm;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipPeriod;
use App\Support\Memberships\MembershipStatusResolver;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Purchase a new membership, or renew one (subclass Renew, route
 * memberships.renew, which fixes the client). Both modes use
 * PurchaseMembership for every rule; this component only gathers input and
 * shows previews.
 */
class Purchase extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public bool $renewal = false;

  /** Fixed in renewal mode; chosen by search in purchase mode (validated on save). */
  public ?int $clientId = null;

  /** One key per form load: a second submit returns the first sale instead of selling twice. */
  #[Locked]
  public string $idempotencyKey = '';

  public string $clientSearch = '';

  public MembershipPurchaseForm $form;

  public function mount(?Client $client = null): void
  {
    $this->renewal = $this->isRenewal();

    if ($this->renewal) {
      $this->authorize('renew', [Membership::class, $client]);
      if (! $client->memberships()->exists()) {
        session()->flash('success', 'This client has no previous membership. Use Purchase Membership instead.');
        $this->redirectRoute('memberships.purchase', ['client' => $client->id]);

        return;
      }
      $this->clientId = $client->id;
    } else {
      $this->authorize('purchase', Membership::class);
      $requested = request()->integer('client');
      if ($requested && Client::active()->whereKey($requested)->exists()) {
        $this->clientId = $requested;
      }
    }

    $this->idempotencyKey = (string) Str::uuid();
    $this->form->date_paid = BusinessDate::today()->format('Y-m-d');
    $this->form->start_date = $this->defaultStartDate();

    if ($this->renewal && ($previous = $this->previousMembership()) && $previous->plan?->is_active) {
      $this->form->plan_id = (string) $previous->membership_plan_id;
    }

    $this->applyPlanDefaults();
  }

  public function render()
  {
    $client = $this->selectedClient();
    $plan = $this->selectedPlan();
    $memberships = $client ? $client->memberships()->get() : collect();

    return view('livewire.membership.purchase', [
      'client' => $client,
      'clientStatus' => $client ? MembershipStatusResolver::forClient($memberships) : null,
      'currentMembership' => $client ? MembershipStatusResolver::currentFor($memberships) : null,
      'upcomingMemberships' => $memberships->filter(fn ($m) => $m->status() === \App\Enums\MembershipStatus::Upcoming)->sortBy('start_date'),
      'previous' => $this->renewal ? $this->previousMembership() : null,
      'searchResults' => $this->searchResults(),
      'plans' => MembershipPlan::active()->orderBy('name')->get(),
      'plan' => $plan,
      'suggestedEnd' => $this->suggestedEnd($plan),
      'overlap' => $this->overlapPreview($client),
      'dayAfterCurrent' => $this->dayAfterLatestEnd(),
      'today' => BusinessDate::today()->format('Y-m-d'),
      'canOverride' => auth()->user()->can('overridePrice', Membership::class),
      'canBackdate' => auth()->user()->can('backdate', Membership::class),
      'canAddClients' => auth()->user()->can('create', Client::class),
    ])->extends('layouts.app');
  }

  // ----- Interaction -----

  public function selectClient($clientId): void
  {
    if ($this->renewal) {
      return;
    }
    $this->clientId = Client::active()->whereKey((int) $clientId)->value('id');
    $this->clientSearch = '';
  }

  public function clearClient(): void
  {
    if (! $this->renewal) {
      $this->clientId = null;
    }
  }

  public function updatedForm($value, $key): void
  {
    if ($key === 'plan_id') {
      $this->applyPlanDefaults();
    } elseif ($key === 'start_date') {
      $this->resetEndDate();
    }
  }

  public function useStartDate(string $which): void
  {
    $date = match ($which) {
      'today' => BusinessDate::today()->format('Y-m-d'),
      'after' => $this->dayAfterLatestEnd(),
      default => null,
    };

    if ($date) {
      $this->form->start_date = $date;
      $this->resetEndDate();
    }
  }

  public function save(PurchaseMembership $purchase)
  {
    $client = Client::findOrFail($this->clientId ?? 0);

    if ($this->renewal) {
      $this->authorize('renew', [Membership::class, $client]);
    } else {
      $this->authorize('purchase', Membership::class);
    }

    $membership = $purchase->handle(
      auth()->user(),
      $client,
      (int) $this->form->plan_id,
      $this->form->payload($this->idempotencyKey),
      $this->renewal ? Membership::SOURCE_RENEWAL : Membership::SOURCE_PURCHASE,
    );

    session()->flash('success', ($this->renewal ? 'Membership renewed' : 'Membership purchased') . ' and payment recorded.');

    return redirect()->route('memberships.show', ['membership' => $membership->id]);
  }

  // ----- Helpers -----

  /** Overridden by Renew. */
  protected function isRenewal(): bool
  {
    return false;
  }

  private function selectedClient(): ?Client
  {
    return $this->clientId ? Client::find($this->clientId) : null;
  }

  private function selectedPlan(): ?MembershipPlan
  {
    return ctype_digit($this->form->plan_id) ? MembershipPlan::active()->find((int) $this->form->plan_id) : null;
  }

  private function applyPlanDefaults(): void
  {
    $plan = $this->selectedPlan();
    $this->form->agreed_price = $plan ? (string) $plan->price : '';
    $this->form->override_reason = '';
    $this->resetEndDate();
  }

  private function resetEndDate(): void
  {
    $end = $this->suggestedEnd($this->selectedPlan());
    $this->form->end_date = $end ?? '';
  }

  private function suggestedEnd(?MembershipPlan $plan): ?string
  {
    if (! $plan || ! BusinessDate::isValid($this->form->start_date)) {
      return null;
    }

    return MembershipPeriod::endDate($plan->duration_unit, $plan->duration_value, BusinessDate::parse($this->form->start_date))->format('Y-m-d');
  }

  private function previousMembership(): ?Membership
  {
    return $this->clientId
      ? Membership::with('plan')->where('client_id', $this->clientId)->notCancelled()->orderByDesc('end_date')->first()
      : null;
  }

  /** The day after the client's latest non-cancelled membership ends, or null. */
  private function dayAfterLatestEnd(): ?string
  {
    $latest = $this->previousMembership();

    return $latest ? $latest->end_date->addDay()->format('Y-m-d') : null;
  }

  private function defaultStartDate(): string
  {
    $today = BusinessDate::today()->format('Y-m-d');
    $after = $this->dayAfterLatestEnd();

    // Never backdate automatically: an expired client renews from today.
    return ($after && $after > $today) ? $after : $today;
  }

  private function overlapPreview(?Client $client): ?Membership
  {
    if (! $client || ! BusinessDate::isValid($this->form->start_date) || ! BusinessDate::isValid($this->form->end_date)) {
      return null;
    }
    $start = BusinessDate::parse($this->form->start_date);
    $end = BusinessDate::parse($this->form->end_date);
    if ($end->lt($start)) {
      return null;
    }

    return Membership::where('client_id', $client->id)->overlapping($start, $end)->orderBy('start_date')->first();
  }

  private function searchResults()
  {
    $term = trim($this->clientSearch);
    if ($this->renewal || $this->clientId || mb_strlen($term) < 2) {
      return collect();
    }

    return Client::active()
      ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
        ->orWhere('email', 'like', "%{$term}%")
        ->orWhere('telephone', 'like', "%{$term}%"))
      ->orderBy('name')
      ->limit(8)
      ->get(['id', 'name', 'email', 'telephone']);
  }
}
