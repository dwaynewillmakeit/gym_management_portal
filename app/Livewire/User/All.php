<?php

namespace App\Livewire\User;

use App\Livewire\Forms\UserForm;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public string $searchName = '';

  /** '' (all), 'active' or 'disabled'. */
  public string $statusFilter = '';

  /** The user open in a modal, or null when creating one. Cannot be changed from the browser. */
  #[Locked]
  public ?int $userId = null;

  public UserForm $form;

  /** Display only, for the roles modal. */
  public string $rolesUserName = '';

  public array $assignedRoles = [];

  public function mount(): void
  {
    $this->authorize('viewAny', User::class);
  }

  public function render()
  {
    $users = User::where('name', 'like', '%' . $this->searchName . '%')
      ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when($this->statusFilter === 'disabled', fn ($q) => $q->where('is_active', false))
      ->with('roles:id,name')
      ->orderBy('name')
      ->paginate(10);

    $roles = Role::orderBy('name')->get();

    return view('livewire.user.all', [
      'users' => $users,
      'roles' => $roles,
      // Header line (Stitch part 6): all staff accounts, whatever the filters.
      'counts' => [
        'total' => User::count(),
        'active' => User::where('is_active', true)->count(),
      ],
      'isEditMode' => $this->userId !== null,
    ])->extends('layouts.app');
  }

  public function updatingSearchName(): void
  {
    $this->resetPage();
  }

  public function updatingStatusFilter(): void
  {
    $this->resetPage();
  }

  public function openAddEditUserModal($userId = null): void
  {
    $this->resetValidation();

    if ($userId) {
      $user = User::findOrFail($userId);
      $this->authorize('update', $user);

      $this->userId = $user->id;
      $this->form->setUser($user);
    } else {
      $this->authorize('create', User::class);

      $this->userId = null;
      $this->form->reset();
    }
  }

  public function save()
  {
    $user = $this->userId ? User::findOrFail($this->userId) : new User();
    $isUpdate = $user->exists;

    $this->authorize($isUpdate ? 'update' : 'create', $isUpdate ? $user : User::class);

    $this->form->validate();

    if ($isUpdate) {
      $active = $this->form->isAccountActive === 'active';

      if (! $active && $user->is(auth()->user())) {
        $this->addError('form.isAccountActive', 'You cannot disable your own account.');

        return null;
      }

      $user->is_active = $active;
    } else {
      $user->is_active = true;
    }

    $user->name = $this->form->name;
    $user->email = $this->form->email;

    if ($this->form->needsPassword()) {
      $user->password = Hash::make($this->form->password);
    }

    $user->save();

    session()->flash('success', $isUpdate ? 'User updated' : 'User stored');

    return redirect()->route('users.all');
  }

  public function openRolesModal($userId): void
  {
    $this->resetValidation();

    $user = User::findOrFail($userId);
    $this->authorize('assignRoles', $user);

    $this->userId = $user->id;
    $this->rolesUserName = $user->name;
    $this->assignedRoles = $user->getRoleNames()->all();
  }

  public function assignRolesToUser()
  {
    $user = User::findOrFail($this->userId);

    $this->authorize('assignRoles', $user);

    // Ignore anything that isn't a real role name.
    $roles = array_values(array_intersect(
      $this->assignedRoles,
      Role::pluck('name')->all()
    ));

    $hasAdmin = $user->isAdmin();
    $willHaveAdmin = in_array('Admin', $roles, true);

    if ($hasAdmin !== $willHaveAdmin && ! auth()->user()->isAdmin()) {
      abort(403, 'Only administrators can grant or remove the Admin role.');
    }

    if ($hasAdmin && ! $willHaveAdmin && $user->is(auth()->user())) {
      $this->addError('assignedRoles', 'You cannot remove the Admin role from your own account.');

      return null;
    }

    $before = $user->getRoleNames()->sort()->values()->all();
    $user->syncRoles($roles);
    $after = collect($roles)->sort()->values()->all();

    if ($before !== $after) {
      AuditTrail::record('roles_changed', $user, ['roles' => $before], ['roles' => $after]);
    }

    session()->flash('success', 'Record Saved');

    return redirect()->route('users.all');
  }
}
