<?php

namespace App\Livewire\Role;

use App\Support\Audit\AuditTrail;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class All extends Component
{
  use AuthorizesRequests;

  /** The built-in role that always has every permission. */
  public const ADMIN_ROLE = 'Admin';

  /** The role open in a modal, or null when adding one. Cannot be changed from the browser. */
  #[Locked]
  public ?int $roleId = null;

  public string $name = '';

  public array $selectedPermissions = [];

  public function mount(): void
  {
    $this->authorize('viewAny', Role::class);
  }

  public function render()
  {
    $roles = Role::withCount('users')->orderBy('name')->get();
    $permissions = Permission::orderBy('name')->get();

    return view('livewire.role.all', [
      'roles' => $roles,
      'permissions' => $permissions,
      'adminRole' => self::ADMIN_ROLE,
    ])->extends('layouts.app');
  }

  public function openAddEditRoleModal($roleId = null): void
  {
    $this->resetValidation();

    if ($roleId) {
      $role = Role::findOrFail($roleId);
      $this->authorize('update', $role);
      $this->ensureNotAdminRole($role);

      $this->roleId = $role->id;
      $this->name = $role->name;
    } else {
      $this->authorize('create', Role::class);

      $this->roleId = null;
      $this->name = '';
    }
  }

  public function saveRole()
  {
    if ($this->roleId) {
      $role = Role::findOrFail($this->roleId);
      $this->authorize('update', $role);
      $this->ensureNotAdminRole($role);
    } else {
      $role = new Role(['guard_name' => 'web']);
      $this->authorize('create', Role::class);
    }

    $this->validate([
      'name' => ['required', 'min:2', 'max:100', Rule::unique('roles', 'name')->ignore($this->roleId)],
    ]);

    $oldName = $role->exists ? $role->name : null;
    $role->name = $this->name;
    $role->save();

    // Spatie roles don't use HasAuditColumns, so record the change here (R56).
    if ($oldName === null) {
      AuditTrail::record('role_created', $role, null, ['name' => $role->name]);
    } elseif ($oldName !== $role->name) {
      AuditTrail::record('role_renamed', $role, ['name' => $oldName], ['name' => $role->name]);
    }

    session()->flash('success', 'Role saved');

    return redirect()->route('roles.all');
  }

  public function openAssignPermissionModal($roleId): void
  {
    $role = Role::findOrFail($roleId);

    $this->authorize('update', $role);
    $this->ensureNotAdminRole($role);

    $this->roleId = $role->id;
    $this->name = $role->name;
    $this->selectedPermissions = $role->permissions->pluck('name')->all();
  }

  public function assignPermissions()
  {
    $role = Role::findOrFail($this->roleId);

    $this->authorize('update', $role);
    $this->ensureNotAdminRole($role);

    // Ignore anything that isn't a real permission name.
    $permissions = array_values(array_intersect(
      $this->selectedPermissions,
      Permission::pluck('name')->all()
    ));

    $before = $role->permissions->pluck('name')->sort()->values()->all();
    $role->syncPermissions($permissions);
    $after = collect($permissions)->sort()->values()->all();

    if ($before !== $after) {
      AuditTrail::record('permissions_changed', $role,
        ['permissions' => array_values(array_diff($before, $after))],
        ['permissions' => array_values(array_diff($after, $before))]);
    }

    session()->flash('success', 'Permissions updated for ' . $role->name);

    return redirect()->route('roles.all');
  }

  /**
   * The Admin role can't be renamed (authorization depends on its name) and
   * always keeps every permission, so nobody may edit it, admins included.
   */
  private function ensureNotAdminRole(Role $role): void
  {
    if ($role->name === self::ADMIN_ROLE) {
      abort(403, 'The Admin role cannot be changed. It always has every permission.');
    }
  }
}
