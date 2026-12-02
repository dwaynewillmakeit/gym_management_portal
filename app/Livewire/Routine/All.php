<?php

namespace App\Livewire\Routine;

use App\Livewire\Forms\RoutineForm;
use App\Models\Routine;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Routine list (C42, R33). With "manage routines" only the user's own
 * routines; with "manage all routines" everyone's, with an owner filter.
 * New routines belong to the user who creates them and open in the builder.
 */
class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  #[Url(as: 'q', except: '')]
  public string $search = '';

  /** 'active' (default), 'inactive' or 'all'. */
  #[Url(as: 'status', except: 'active')]
  public string $statusFilter = 'active';

  /** Owner user id; only used with "manage all routines". */
  #[Url(as: 'owner', except: '')]
  public string $ownerFilter = '';

  public RoutineForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', Routine::class);
  }

  public function updating($property): void
  {
    if (in_array($property, ['search', 'statusFilter', 'ownerFilter'], true)) {
      $this->resetPage('routinePage');
    }
  }

  public function render()
  {
    $user = auth()->user();
    $viewAll = $user->can('viewAll', Routine::class);

    $routines = Routine::query()
      ->with('owner:id,name')
      ->withCount('exercises')
      ->when(! $viewAll, fn ($q) => $q->ownedBy($user))
      ->when($viewAll && $this->ownerFilter !== '', fn ($q) => $q->where('owner_id', (int) $this->ownerFilter))
      ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
      ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
      ->orderByDesc('is_active')
      ->orderBy('name')
      ->paginate(15, ['*'], 'routinePage');

    $owners = $viewAll
      ? User::whereIn('id', Routine::select('owner_id'))->orderBy('name')->get(['id', 'name'])
      : collect();

    return view('livewire.routine.all', [
      'routines' => $routines,
      'viewAll' => $viewAll,
      'owners' => $owners,
      'filtered' => $this->search !== '' || $this->statusFilter !== 'active' || $this->ownerFilter !== '',
    ])->extends('layouts.app');
  }

  public function clearFilters(): void
  {
    $this->reset('search', 'statusFilter', 'ownerFilter');
    $this->resetPage('routinePage');
  }

  public function openAddModal(): void
  {
    $this->authorize('create', Routine::class);

    $this->resetValidation();
    $this->form->reset();
  }

  public function save()
  {
    $this->authorize('create', Routine::class);

    $routine = new Routine();
    $routine->forceFill($this->form->values(auth()->id()) + ['owner_id' => auth()->id()])->save();

    session()->flash('success', 'Routine created. Add its exercises below.');

    return redirect()->route('routines.show', ['routine' => $routine->id]);
  }
}
