<?php

namespace App\Http\Livewire\User;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  // Display only. Whether a save creates or updates is decided by
  // $this->user->exists, never by this browser-editable flag.
  public bool $isEditMode = false;
  public bool $isChangingPassword = false;

  public string $isAccountActive = 'active';
  public string $searchName = '';

  public User $user;

  public string $password = '';

  public array $assignedRoles = [];

  protected array $rules = [
    'user.name' => 'required|min:3',
    'user.email' => 'required|email|unique:users,email',
  ];

  public function mount(): void
  {
    $this->authorize('viewAny', User::class);

    $this->user = new User();
  }

  public function render()
  {
    $users = User::where('name', 'like', '%' . $this->searchName . '%')
      ->orderBy('name')
      ->paginate(10);

    $roles = Role::orderBy('name')->get();

    return view('livewire.user.all', ['users' => $users, 'roles' => $roles])->extends("layouts.app");
  }

  public function updatingSearchName(): void
  {
    $this->resetPage();
  }

  public function openAddEditUserModal($userId = null): void
  {
    $this->resetValidation();
    $this->reset(['password', 'isChangingPassword']);

    if ($userId) {
      $user = User::findOrFail($userId);
      $this->authorize('update', $user);

      $this->isEditMode = true;
      $this->isAccountActive = $user->is_active ? 'active' : 'disable';
    } else {
      $user = new User();
      $this->authorize('create', User::class);

      $this->isEditMode = false;
      $this->isAccountActive = 'active';
    }

    $this->user = $user;
  }

  public function save()
  {
    $isUpdate = $this->user->exists;

    if ($isUpdate) {
      $this->authorize('update', $this->user);
    } else {
      $this->authorize('create', User::class);
    }

    $this->rules['user.email'] .= ',' . $this->user->id;
    $this->validate();

    if (! $isUpdate || $this->isChangingPassword) {
      $this->validate(['password' => ['required', Rules\Password::defaults()]]);
      $this->user->password = Hash::make($this->password);
    }

    if ($isUpdate) {
      $active = $this->isAccountActive === 'active';

      if (! $active && $this->user->is(auth()->user())) {
        $this->addError('isAccountActive', 'You cannot disable your own account.');

        return null;
      }

      $this->user->is_active = $active;
    } else {
      $this->user->is_active = true;
    }

    $this->user->save();

    session()->flash("success", $isUpdate ? 'User updated' : 'User stored');

    return redirect()->route('users.all');
  }

  public function openRolesModal($userId): void
  {
    $this->resetValidation();

    $user = User::findOrFail($userId);
    $this->authorize('assignRoles', $user);

    $this->user = $user;
    $this->assignedRoles = $user->getRoleNames()->all();
  }

  public function assignRolesToUser()
  {
    $this->authorize('assignRoles', $this->user);

    // Ignore anything that isn't a real role name.
    $roles = array_values(array_intersect(
      $this->assignedRoles,
      Role::pluck('name')->all()
    ));

    $hasAdmin = $this->user->isAdmin();
    $willHaveAdmin = in_array('Admin', $roles, true);

    if ($hasAdmin !== $willHaveAdmin && ! auth()->user()->isAdmin()) {
      abort(403, 'Only administrators can grant or remove the Admin role.');
    }

    if ($hasAdmin && ! $willHaveAdmin && $this->user->is(auth()->user())) {
      $this->addError('assignedRoles', 'You cannot remove the Admin role from your own account.');

      return null;
    }

    $this->user->syncRoles($roles);

    session()->flash("success", "Record Saved");

    return redirect()->route('users.all');
  }
}
