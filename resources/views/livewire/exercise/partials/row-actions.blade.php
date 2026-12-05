{{-- Exercise list actions, shared by the table and the phone cards. Expects $exercise and $canManage. --}}
<a href="{{ route('exercises.show', ['exercise' => $exercise->id]) }}" class="btn btn-sm btn-outline-secondary">View</a>
@if($canManage)
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditExerciseModal" wire:click="openAddEditModal({{ $exercise->id }})">
    Edit
  </button>
  @if($exercise->is_active)
    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="setActive({{ $exercise->id }}, false)"
            wire:confirm="Deactivate {{ $exercise->name }}? It stays in the catalogue but can no longer be added to new routines.">
      Deactivate
    </button>
  @else
    <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive({{ $exercise->id }}, true)">
      Activate
    </button>
  @endif
@endif
