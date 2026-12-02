<?php

namespace App\Http\Livewire\Role;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class All extends Component
{
  use AuthorizesRequests;

  /** The built-in role that always has every permission. */
  public const ADMIN_ROLE = 'Admin';

  public Role $role;

  public array $selectedPermissions = [];

  protected array $rules = [
    'role.name' => 'required|min:2|max:100|unique:roles,name',
  ];

  public function mount(): void
  {
    $this->authorize('viewAny', Role::class);

    $this->role = new Role();
  }

  public function render()
  {
    $roles = Role::orderBy('name')->get();
    $permissions = Permission::orderBy('name')->get();

    return view('livewire.role.all', [
      'roles' => $roles,
      'permissions' => $permissions,
      'adminRole' => self::ADMIN_ROLE,
    ])->extends("layouts.app");
  }

  public function openAddEditRoleModal($roleId = null): void
  {
    $this->resetValidation();

    if ($roleId) {
      $role = Role::findOrFail($roleId);
      $this->authorize('update', $role);
      $this->ensureNotAdminRole($role);
    } else {
      $role = new Role();
      $this->authorize('create', Role::class);
    }

    $this->role = $role;
  }

  public function saveRole()
  {
    if ($this->role->exists) {
      $this->authorize('update', $this->role);
      $this->ensureNotAdminRole($this->role);
    } else {
      $this->authorize('create', Role::class);
    }

    $this->rules['role.name'] .= ',' . $this->role->id;
    $this->validate();

    if (! $this->role->exists) {
      $this->role->guard_name = 'web';
    }

    $this->role->save();

    session()->flash("success", "Role saved");

    return redirect()->route('roles.all');
  }

  public function openAssignPermissionModal($roleId): void
  {
    $role = Role::findOrFail($roleId);

    $this->authorize('update', $role);
    $this->ensureNotAdminRole($role);

    $this->role = $role;
    $this->selectedPermissions = $role->permissions->pluck('name')->all();
  }

  public function assignPermissions()
  {
    $this->authorize('update', $this->role);
    $this->ensureNotAdminRole($this->role);

    // Ignore anything that isn't a real permission name.
    $permissions = array_values(array_intersect(
      $this->selectedPermissions,
      Permission::pluck('name')->all()
    ));

    $this->role->syncPermissions($permissions);

    session()->flash("success", "Permissions updated for " . $this->role->name);

    return redirect()->route('roles.all');
  }

  /**
   * The Admin role can't be renamed (authorization depends on its name) and
   * always keeps every permission, so nobody may edit it, admins included.
   */
  private function ensureNotAdminRole(Role $role): void
  {
    if ($role->getOriginal('name') === self::ADMIN_ROLE) {
      abort(403, 'The Admin role cannot be changed. It always has every permission.');
    }
  }
}
