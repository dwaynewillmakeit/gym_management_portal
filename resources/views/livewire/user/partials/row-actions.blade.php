{{-- Users list actions, shared by the table and the phone cards. Expects $user. --}}
@can('update', $user)
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditUserModal" wire:click="openAddEditUserModal({{ $user->id }})">
    Edit
  </button>
@endcan
@can('assignRoles', $user)
  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
          data-bs-target="#assignRolesModal" wire:click="openRolesModal({{ $user->id }})">
    Roles
  </button>
@endcan
