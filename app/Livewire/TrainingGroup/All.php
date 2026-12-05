<?php

namespace App\Livewire\TrainingGroup;

use App\Livewire\Forms\TrainingGroupForm;
use App\Models\TrainingGroup;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Training group list with add/edit modal and deactivate/reactivate
 * (decisions C34–C37, R30). Trainers with only "view assigned clients" see
 * the active groups they lead, read only.
 */
class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public string $search = '';

  /** 'active' (default), 'inactive' or '' (all). */
  public string $statusFilter = 'active';

  #[Locked]
  public ?int $groupId = null;

  public TrainingGroupForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', TrainingGroup::class);
  }

  public function updatingSearch(): void
  {
    $this->resetPage('groupPage');
  }

  public function updatingStatusFilter(): void
  {
    $this->resetPage('groupPage');
  }

  public function render()
  {
    $user = auth()->user();
    $onlyLed = ! $user->can('viewAll', TrainingGroup::class);

    $groups = TrainingGroup::query()
      ->withCount('currentMembers')
      ->with(['currentTrainers.trainer.user:id,name'])
      ->when($onlyLed, fn ($q) => $q->ledBy($user))
      ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
      ->when(! $onlyLed && $this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when(! $onlyLed && $this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
      ->orderByDesc('is_active')
      ->orderBy('name')
      ->paginate(10, ['*'], 'groupPage');

    // Pill counts for the status filter (not shown to trainers, who only see the active groups they lead).
    $statusCounts = $onlyLed ? null : TrainingGroup::query()
      ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
      ->selectRaw('is_active, count(*) as total')->groupBy('is_active')->pluck('total', 'is_active');

    return view('livewire.training-group.all', [
      'groups' => $groups,
      'onlyLed' => $onlyLed,
      'statusCounts' => $statusCounts === null ? null : [
        'active' => (int) ($statusCounts[1] ?? 0),
        'inactive' => (int) ($statusCounts[0] ?? 0),
      ],
      // Group workout logging, checked per group with the route's policy; the
      // button leads to today's session or the current plan (null = no button).
      'logUrls' => $groups->getCollection()->mapWithKeys(fn ($g) => [
        $g->id => $user->can('createForGroup', [\App\Models\WorkoutLog::class, $g]) ? $g->logUrl() : null,
      ]),
      'canManage' => $user->can('create', TrainingGroup::class),
    ])->extends('layouts.app');
  }

  public function openAddEditModal($groupId = null): void
  {
    $this->resetValidation();

    if ($groupId) {
      $group = TrainingGroup::findOrFail($groupId);
      $this->authorize('update', $group);

      $this->groupId = $group->id;
      $this->form->setGroup($group);
    } else {
      $this->authorize('create', TrainingGroup::class);

      $this->groupId = null;
      $this->form->reset();
    }
  }

  public function save()
  {
    if ($this->groupId) {
      $group = TrainingGroup::findOrFail($this->groupId);
      $this->authorize('update', $group);
      $values = $this->form->values($group->id, $group->currentMembers()->count());
    } else {
      $group = new TrainingGroup();
      $this->authorize('create', TrainingGroup::class);
      $values = $this->form->values();
    }

    $group->forceFill($values)->save();

    session()->flash('success', 'Training group saved.');

    return redirect()->route('training-groups.show', ['group' => $group->id]);
  }

  public function setActive($groupId, bool $active)
  {
    $group = TrainingGroup::findOrFail($groupId);
    $this->authorize('update', $group);

    $group->is_active = $active;
    $group->save();

    session()->flash('success', $active
      ? "{$group->name} is active again."
      : "{$group->name} is inactive. Its members and trainers are kept, but no one can be added and trainers no longer see its members.");

    return redirect()->route('training-groups.all');
  }
}
