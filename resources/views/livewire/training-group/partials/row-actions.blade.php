{{-- Training group list actions. Expects $group, $canLog (per group id) and $canManage. --}}
@if($canLog[$group->id] ?? false)
  <a href="{{ route('workout-logs.group-create', ['group' => $group->id]) }}" class="btn btn-sm btn-outline-primary" title="Log group workout">
    <span class="tf-icons bx bx-dumbbell me-1"></span>Log
  </a>
@endif
<a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="btn btn-sm btn-outline-secondary">View</a>
@if($canManage)
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditGroupModal" wire:click="openAddEditModal({{ $group->id }})">
    Edit
  </button>
  @if($group->is_active)
    <button type="button" class="btn btn-sm btn-outline-danger"
            wire:click="setActive({{ $group->id }}, false)"
            wire:confirm="Deactivate {{ $group->name }}? Members and trainers are kept, but no one can be added and trainers no longer see its members until you reactivate it.">
      Deactivate
    </button>
  @else
    <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive({{ $group->id }}, true)">
      Reactivate
    </button>
  @endif
@endif
