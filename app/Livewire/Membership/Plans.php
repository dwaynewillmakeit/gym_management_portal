<?php

namespace App\Livewire\Membership;

use App\Livewire\Forms\MembershipPlanForm;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Membership plan list with add/edit modal and activate/deactivate.
 * Plans are never deleted: memberships keep their own copy of the plan terms.
 */
class Plans extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public string $search = '';

  /** '' (all), 'active' or 'inactive'. */
  public string $statusFilter = '';

  /** The plan open in the modal, or null when adding one. */
  #[Locked]
  public ?int $planId = null;

  public MembershipPlanForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', MembershipPlan::class);
  }

  public function updatingSearch(): void
  {
    $this->resetPage();
  }

  public function updatingStatusFilter(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $plans = MembershipPlan::query()
      ->withCount('memberships')
      ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
      ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
      ->orderByDesc('is_active')
      ->orderBy('name')
      ->paginate(10, ['*'], 'planPage');

    return view('livewire.membership.plans', ['plans' => $plans])->extends('layouts.app');
  }

  public function openAddEditPlanModal($planId = null): void
  {
    $this->resetValidation();

    if ($planId) {
      $plan = MembershipPlan::findOrFail($planId);
      $this->authorize('update', $plan);

      $this->planId = $plan->id;
      $this->form->setPlan($plan);
    } else {
      $this->authorize('create', MembershipPlan::class);

      $this->planId = null;
      $this->form->reset();
    }
  }

  /** Pre-fill the usual warning period when the unit changes on a new plan. */
  public function updatedForm($value, $key): void
  {
    if ($key === 'duration_unit' && ! $this->planId && isset(MembershipPlan::DEFAULT_WARNING_DAYS[$value])) {
      $this->form->expiry_warning_days = (string) MembershipPlan::DEFAULT_WARNING_DAYS[$value];
    }
  }

  public function savePlan()
  {
    if ($this->planId) {
      $plan = MembershipPlan::findOrFail($this->planId);
      $this->authorize('update', $plan);
    } else {
      $plan = new MembershipPlan();
      $this->authorize('create', MembershipPlan::class);
    }

    $plan->forceFill($this->form->values($this->planId));
    $plan->save();

    session()->flash('success', 'Membership plan saved');

    return redirect()->route('memberships.plans');
  }

  public function setActive($planId, bool $active)
  {
    $plan = MembershipPlan::findOrFail($planId);
    $this->authorize('update', $plan);

    $plan->is_active = $active;
    $plan->save();

    session()->flash('success', $active
      ? "{$plan->name} is active and can be sold again."
      : "{$plan->name} is inactive. Existing memberships on this plan stay valid.");

    return redirect()->route('memberships.plans');
  }
}
