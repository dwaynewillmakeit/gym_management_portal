{{-- Membership plan actions, shared by the table and the phone cards. Expects $plan. --}}
@can('update', $plan)
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditPlanModal" wire:click="openAddEditPlanModal({{ $plan->id }})">
    Edit
  </button>
  @if($plan->is_active)
    <button type="button" class="btn btn-sm btn-outline-danger"
            wire:click="setActive({{ $plan->id }}, false)"
            wire:confirm="Deactivate {{ $plan->name }}? It can no longer be sold, but existing memberships on this plan stay valid.">
      Deactivate
    </button>
  @else
    <button type="button" class="btn btn-sm btn-outline-success"
            wire:click="setActive({{ $plan->id }}, true)">
      Activate
    </button>
  @endif
@endcan
