<?php

namespace App\Livewire\Trainer;

use App\Actions\Trainers\DeactivateTrainer;
use App\Livewire\Forms\TrainerProfileForm;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

/**
 * Trainer list with onboarding / edit modal and deactivate / reactivate
 * (decisions R6, R26, R28). Profiles are never deleted.
 */
class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public string $search = '';

  /** '' (all), 'active' or 'inactive'. */
  public string $statusFilter = 'active';

  /** The profile open in the modal, or null when onboarding. */
  #[Locked]
  public ?int $trainerId = null;

  public TrainerProfileForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', TrainerProfile::class);
  }

  public function updatingSearch(): void
  {
    $this->resetPage('trainerPage');
  }

  public function updatingStatusFilter(): void
  {
    $this->resetPage('trainerPage');
  }

  public function render()
  {
    $trainers = TrainerProfile::query()
      ->with('user:id,name,email,is_active')
      ->withCount('currentAssignments')
      ->when($this->search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u
        ->where('name', 'like', '%' . $this->search . '%')
        ->orWhere('email', 'like', '%' . $this->search . '%')))
      ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
      ->orderByDesc('is_active')
      ->orderBy(User::select('name')->whereColumn('users.id', 'trainer_profiles.user_id'))
      ->paginate(10, ['*'], 'trainerPage');

    $canManage = auth()->user()->can('create', TrainerProfile::class);

    return view('livewire.trainer.all', [
      'trainers' => $trainers,
      'canManage' => $canManage,
      // Only staff who could be onboarded: active and not yet trainers.
      'availableUsers' => $canManage && $this->trainerId === null
        ? User::where('is_active', true)->whereDoesntHave('trainerProfile')->orderBy('name')->get(['id', 'name', 'email'])
        : collect(),
      'editingName' => $this->trainerId ? TrainerProfile::with('user:id,name')->find($this->trainerId)?->user?->name : null,
    ])->extends('layouts.app');
  }

  public function openAddEditModal($trainerId = null): void
  {
    $this->resetValidation();

    if ($trainerId) {
      $trainer = TrainerProfile::findOrFail($trainerId);
      $this->authorize('update', $trainer);

      $this->trainerId = $trainer->id;
      $this->form->setProfile($trainer);
    } else {
      $this->authorize('create', TrainerProfile::class);

      $this->trainerId = null;
      $this->form->reset();
    }
  }

  public function save()
  {
    if ($this->trainerId) {
      $trainer = TrainerProfile::findOrFail($this->trainerId);
      $this->authorize('update', $trainer);

      $trainer->forceFill($this->form->values($trainer->id))->save();
      session()->flash('success', 'Trainer profile saved.');

      return redirect()->route('trainers.all');
    }

    $this->authorize('create', TrainerProfile::class);
    $values = $this->form->values();

    DB::transaction(function () use ($values) {
      $trainer = new TrainerProfile();
      $trainer->forceFill($values)->save();

      // The seeder creates the role with its starting permissions; this only
      // guards against a database where it hasn't run yet.
      $role = Role::findOrCreate(TrainerProfile::ROLE, 'web');
      $before = $trainer->user->getRoleNames()->sort()->values()->all();
      $trainer->user->assignRole($role);
      $after = $trainer->user->getRoleNames()->sort()->values()->all();
      if ($before !== $after) {
        AuditTrail::record('roles_changed', $trainer->user, ['roles' => $before], ['roles' => $after]);
      }
    });

    session()->flash('success', 'Trainer added. They now have the Trainer role.');

    return redirect()->route('trainers.all');
  }

  public function deactivate($trainerId, DeactivateTrainer $deactivate)
  {
    $trainer = TrainerProfile::with('user:id,name')->findOrFail($trainerId);
    $this->authorize('update', $trainer);

    $ended = $deactivate->handle(auth()->user(), $trainer);

    session()->flash('success', "{$trainer->user->name} is inactive."
      . ($ended ? " {$ended} client " . ($ended === 1 ? 'assignment was' : 'assignments were') . ' ended.' : ''));

    return redirect()->route('trainers.all');
  }

  public function reactivate($trainerId)
  {
    $trainer = TrainerProfile::with('user:id,name')->findOrFail($trainerId);
    $this->authorize('update', $trainer);

    $trainer->is_active = true;
    $trainer->save();

    session()->flash('success', "{$trainer->user->name} is active and can take clients again.");

    return redirect()->route('trainers.all');
  }
}
