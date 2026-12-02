<?php

namespace App\Livewire\Exercise;

use App\Enums\ExerciseListType;
use App\Livewire\Forms\ExerciseForm;
use App\Models\Exercise;
use App\Models\ExerciseListItem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Exercise catalogue list with filters, add/edit modal and deactivate (MVP 06). */
class All extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  #[Url(as: 'q', except: '')]
  public string $search = '';

  #[Url(as: 'category', except: '')]
  public string $categoryFilter = '';

  #[Url(as: 'muscle', except: '')]
  public string $muscleFilter = '';

  #[Url(as: 'equipment', except: '')]
  public string $equipmentFilter = '';

  /** 'active' (default), 'inactive' or 'all'. */
  #[Url(as: 'status', except: 'active')]
  public string $statusFilter = 'active';

  #[Locked]
  public ?int $exerciseId = null;

  public ExerciseForm $form;

  public function mount(): void
  {
    $this->authorize('viewAny', Exercise::class);
  }

  public function updating($name): void
  {
    if (in_array($name, ['search', 'categoryFilter', 'muscleFilter', 'equipmentFilter', 'statusFilter'], true)) {
      $this->resetPage('exercisePage');
    }
  }

  public function clearFilters(): void
  {
    $this->reset('search', 'categoryFilter', 'muscleFilter', 'equipmentFilter', 'statusFilter');
    $this->resetPage('exercisePage');
  }

  public function render()
  {
    $exercises = Exercise::query()
      ->with(['category:id,name', 'muscleGroup:id,name', 'equipment:id,name'])
      ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
      ->when(ctype_digit($this->categoryFilter), fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
      ->when(ctype_digit($this->muscleFilter), fn ($q) => $q->where('muscle_group_id', (int) $this->muscleFilter))
      ->when(ctype_digit($this->equipmentFilter), fn ($q) => $q->where('equipment_id', (int) $this->equipmentFilter))
      ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
      ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
      ->orderByDesc('is_active')
      ->orderBy('name')
      ->paginate(15, ['*'], 'exercisePage');

    $lists = ExerciseListItem::orderByDesc('is_active')->orderBy('name')->get()->groupBy(fn ($i) => $i->type->value);

    return view('livewire.exercise.all', [
      'exercises' => $exercises,
      'lists' => $lists,
      'canManage' => auth()->user()->can('create', Exercise::class),
      'filtered' => $this->search !== '' || $this->categoryFilter !== '' || $this->muscleFilter !== ''
        || $this->equipmentFilter !== '' || $this->statusFilter !== 'active',
      // Choices in the modal: active entries, plus any inactive one the edited exercise already uses.
      'choices' => $this->choices($lists),
    ])->extends('layouts.app');
  }

  public function openAddEditModal($exerciseId = null): void
  {
    $this->resetValidation();

    if ($exerciseId) {
      $exercise = Exercise::findOrFail($exerciseId);
      $this->authorize('update', $exercise);

      $this->exerciseId = $exercise->id;
      $this->form->setExercise($exercise);
    } else {
      $this->authorize('create', Exercise::class);

      $this->exerciseId = null;
      $this->form->reset();
    }
  }

  public function save()
  {
    if ($this->exerciseId) {
      $exercise = Exercise::findOrFail($this->exerciseId);
      $this->authorize('update', $exercise);
      $values = $this->form->values($exercise->id, [$exercise->category_id, $exercise->muscle_group_id, $exercise->equipment_id]);
    } else {
      $exercise = new Exercise();
      $this->authorize('create', Exercise::class);
      $values = $this->form->values();
    }

    $exercise->forceFill($values)->save();

    session()->flash('success', "{$exercise->name} saved.");

    return redirect()->route('exercises.all', array_filter([
      'q' => $this->search, 'category' => $this->categoryFilter, 'muscle' => $this->muscleFilter,
      'equipment' => $this->equipmentFilter, 'status' => $this->statusFilter === 'active' ? '' : $this->statusFilter,
    ]));
  }

  public function setActive($exerciseId, bool $active)
  {
    $exercise = Exercise::findOrFail($exerciseId);
    $this->authorize('update', $exercise);

    $exercise->is_active = $active;
    $exercise->save();

    session()->flash('success', $active
      ? "{$exercise->name} is active again."
      : "{$exercise->name} is inactive and can no longer be added to new routines.");

    return redirect()->route('exercises.all');
  }

  private function choices($lists): array
  {
    $current = $this->exerciseId ? Exercise::find($this->exerciseId) : null;
    $keep = array_filter([$current?->category_id, $current?->muscle_group_id, $current?->equipment_id]);

    $choices = [];
    foreach (ExerciseListType::cases() as $type) {
      $choices[$type->value] = ($lists[$type->value] ?? collect())
        ->filter(fn ($i) => $i->is_active || in_array($i->id, $keep, true))
        ->values();
    }

    return $choices;
  }
}
