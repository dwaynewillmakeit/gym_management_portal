<?php

namespace App\Livewire\TrainingPlan;

use App\Livewire\Forms\TrainingPlanForm;
use App\Models\Client;
use App\Models\TrainingGroup;
use App\Models\TrainingPlan;
use App\Support\BusinessDate;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Training plans card on a client profile or a training group page (C46,
 * R36). On a client profile it also lists the plans of the groups the client
 * is currently in (read only here; managed on the group's plan page).
 */
class Plans extends Component
{
  use AuthorizesRequests;

  public ?Client $client = null;

  public ?TrainingGroup $group = null;

  public TrainingPlanForm $form;

  public function mount(?Client $client = null, ?TrainingGroup $group = null): void
  {
    // Livewire may inject an empty model for the parameter that wasn't passed.
    $this->client = $client?->exists ? $client : null;
    $this->group = $group?->exists ? $group : null;

    $this->authorizeView();
  }

  public function render()
  {
    $today = BusinessDate::today();
    $user = auth()->user();

    $plans = TrainingPlan::query()
      ->withCount('workouts')
      ->when($this->client, fn ($q) => $q->where('client_id', $this->client->id))
      ->when($this->group, fn ($q) => $q->where('training_group_id', $this->group->id))
      ->inDisplayOrder($today)
      ->get();

    $groupPlans = collect();
    if ($this->client) {
      $groupIds = $this->client->groupMemberships()->current()->pluck('training_group_id');
      $groupPlans = TrainingPlan::query()
        ->with('group:id,name,is_active')
        ->withCount('workouts')
        ->whereIn('training_group_id', $groupIds)
        ->inDisplayOrder($today)
        ->get()
        ->filter(fn ($plan) => $plan->status($today) !== TrainingPlan::STATUS_FINISHED);
    }

    return view('livewire.training-plan.plans', [
      'plans' => $plans,
      'groupPlans' => $groupPlans,
      'today' => $today,
      'canCreate' => $this->client
        ? $user->can('createForClient', [TrainingPlan::class, $this->client])
        : $user->can('createForGroup', [TrainingPlan::class, $this->group]),
      'targetActive' => $this->client ? $this->client->isActive() : (bool) $this->group?->is_active,
    ]);
  }

  public function openAddModal(): void
  {
    $this->authorizeCreate();

    $this->resetValidation();
    $this->form->setDefaults();
  }

  public function save()
  {
    $this->authorizeCreate();

    if ($this->client && ! $this->client->fresh()->isActive()) {
      throw ValidationException::withMessages(['form.name' => "{$this->client->name} is inactive. Reactivate the client first."]);
    }
    if ($this->group && ! $this->group->fresh()->is_active) {
      throw ValidationException::withMessages(['form.name' => 'Reactivate this group before giving it a plan.']);
    }

    $plan = new TrainingPlan();
    $plan->forceFill($this->form->values() + [
      'client_id' => $this->client?->id,
      'training_group_id' => $this->group?->id,
    ])->save();

    session()->flash('success', 'Training plan created. Add its workouts below.');

    return redirect()->route('training-plans.show', ['plan' => $plan->id]);
  }

  private function authorizeView(): void
  {
    if ($this->client) {
      $this->authorize('viewForClient', [TrainingPlan::class, $this->client]);
    } elseif ($this->group) {
      $this->authorize('viewForGroup', [TrainingPlan::class, $this->group]);
    } else {
      abort(404);
    }
  }

  private function authorizeCreate(): void
  {
    if ($this->client) {
      $this->authorize('createForClient', [TrainingPlan::class, $this->client]);
    } elseif ($this->group) {
      $this->authorize('createForGroup', [TrainingPlan::class, $this->group]);
    } else {
      abort(404);
    }
  }
}
