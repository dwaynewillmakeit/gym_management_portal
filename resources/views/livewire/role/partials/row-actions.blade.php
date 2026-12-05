{{-- Roles list actions, shared by the table and the phone rows. Expects $role and $adminRole. --}}
@if($role->name === $adminRole)
  <span class="badge bg-label-secondary">Always has every permission</span>
@else
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditRoleModal" wire:click="openAddEditRoleModal({{ $role->id }})">Rename</button>
  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
          data-bs-target="#assignPermissionModal" wire:click="openAssignPermissionModal({{ $role->id }})">Permissions</button>
@endif
