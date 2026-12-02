<?php

namespace App\Livewire\Routine;

use App\Actions\Routines\RoutineOrder;
use App\Actions\Routines\SaveRoutineExercise;
use App\Livewire\Forms\RoutineExerciseForm;
use App\Livewire\Forms\RoutineForm;
use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Routine builder (C42–C44, R33–R35): details, and an ordered list of
 * exercises with per-set targets. Every action re-checks the policy and
 * loads routine exercises through the routine.
 */
class Show extends Component
{
  use AuthorizesRequests;

  public Routine $routine;

  public RoutineForm $details;

  public RoutineExerciseForm $form;

  #[Locked]
  public ?int $routineExerciseId = null;

  public function mount(Routine $routine): void
  {
    $this->authorize('view', $routine);

    $this->routine = $routine;
  }

  public function render()
  {
    $this->routine->loadMissing(['owner:id,name', 'creator:id,name']);

    $rows = $this->routine->exercises()
      ->with(['exercise:id,name,category_id,is_active,tracks_reps,tracks_weight,tracks_duration,tracks_distance', 'exercise.category:id,name', 'sets'])
      ->get();

    $keepId = $this->routineExerciseId
      ? $rows->firstWhere('id', $this->routineExerciseId)?->exercise_id
      : null;

    $choices = Exercise::query()
      ->with('category:id,name')
      ->where(fn ($q) => $q->where('is_active', true)->when($keepId, fn ($q) => $q->orWhere('id', $keepId)))
      ->orderBy('name')
      ->get(['id', 'name', 'category_id', 'is_active', 'tracks_reps', 'tracks_weight', 'tracks_duration', 'tracks_distance']);

    $selected = $choices->firstWhere('id', (int) $this->form->exercise_id);

    return view('livewire.routine.show', [
      'rows' => $rows,
      'choiceGroups' => $choices->sortBy(fn ($e) => $e->category?->name)->groupBy(fn ($e) => $e->category?->name ?? 'Other'),
      'selected' => $selected,
      'canEdit' => $this->routine->is_active,
      'canViewExercises' => auth()->user()->can('view exercises'),
    ])->extends('layouts.app');
  }

  // --- Details ---------------------------------------------------------

  public function openDetailsModal(): void
  {
    $this->authorize('update', $this->routine);

    $this->resetValidation();
    $this->details->setRoutine($this->routine);
  }

  public function saveDetails()
  {
    $this->authorize('update', $this->routine);

    $this->routine->forceFill($this->details->values($this->routine->owner_id, $this->routine->id))->save();

    session()->flash('success', 'Routine saved.');

    return redirect()->route('routines.show', ['routine' => $this->routine->id]);
  }

  public function setActive(bool $active)
  {
    $this->authorize('update', $this->routine);

    $this->routine->is_active = $active;
    $this->routine->save();

    session()->flash('success', $active
      ? "{$this->routine->name} is active again."
      : "{$this->routine->name} is inactive. It is kept, but can't be changed until it is reactivated.");

    return redirect()->route('routines.show', ['routine' => $this->routine->id]);
  }

  // --- Exercises -------------------------------------------------------

  public function openExerciseModal($routineExerciseId = null): void
  {
    $this->authorize('update', $this->routine);

    $this->resetValidation();

    if ($routineExerciseId) {
      $row = $this->routine->exercises()->with('sets')->findOrFail($routineExerciseId);
      $this->routineExerciseId = $row->id;
      $this->form->setRoutineExercise($row);
    } else {
      $this->routineExerciseId = null;
      $this->form->reset();
    }
  }

  public function addSet(): void
  {
    $this->authorize('update', $this->routine);
    $this->form->addSet();
  }

  public function removeSet(int $index): void
  {
    $this->authorize('update', $this->routine);
    $this->form->removeSet($index);
  }

  public function saveExercise(SaveRoutineExercise $action)
  {
    $this->authorize('update', $this->routine);

    $row = $this->routineExerciseId
      ? $this->routine->exercises()->findOrFail($this->routineExerciseId)
      : null;

    $values = $this->form->values($row?->exercise_id);
    $action->handle($this->routine, $row, $values);

    session()->flash('success', $row ? 'Exercise updated.' : 'Exercise added.');

    return redirect()->route('routines.show', ['routine' => $this->routine->id]);
  }

  public function moveExercise($routineExerciseId, int $direction, RoutineOrder $order): void
  {
    $this->authorize('update', $this->routine);

    $order->move($this->routine, (int) $routineExerciseId, $direction);
  }

  public function removeExercise($routineExerciseId, RoutineOrder $order): void
  {
    $this->authorize('update', $this->routine);

    $order->remove($this->routine, (int) $routineExerciseId);
  }
}
