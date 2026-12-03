<?php

namespace App\Livewire\TrainingPlan;

use App\Actions\TrainingPlans\PlanExercises;
use App\Actions\TrainingPlans\PlanWorkouts;
use App\Livewire\Forms\RoutineExerciseForm;
use App\Livewire\Forms\TrainingPlanForm;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\TrainingPlan;
use App\Support\BusinessDate;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Training plan page (C46–C48, R36–R38): details, workouts copied from
 * routines, and each workout's exercises (same editor as the routine
 * builder). Workouts and exercises are always loaded through the plan.
 */
class Show extends Component
{
  use AuthorizesRequests;

  public const WORKOUT_NAME_MAX = 150;

  public TrainingPlan $plan;

  public TrainingPlanForm $details;

  public RoutineExerciseForm $form;

  /** Workout the exercise modal adds to / edits in. */
  #[Locked]
  public ?int $workoutId = null;

  /** Workout being renamed; null when adding a workout. */
  #[Locked]
  public ?int $renamingWorkoutId = null;

  #[Locked]
  public ?int $planExerciseId = null;

  public string $workoutName = '';

  public string $workoutRoutineId = '';

  public function mount(TrainingPlan $plan): void
  {
    $this->authorize('view', $plan);

    $this->plan = $plan;
  }

  public function render()
  {
    $user = auth()->user();
    $this->plan->loadMissing(['client:id,name,status', 'group:id,name,is_active', 'creator:id,name']);

    $workouts = $this->plan->workouts()
      ->with([
        'sourceRoutine:id,name',
        'exercises.exercise:id,name,category_id,is_active,tracks_reps,tracks_weight,tracks_duration,tracks_distance',
        'exercises.exercise.category:id,name',
        'exercises.sets',
      ])
      ->get();

    $canEdit = $user->can('update', $this->plan);

    $keepId = null;
    if ($this->planExerciseId) {
      $keepId = $workouts->flatMap->exercises->firstWhere('id', $this->planExerciseId)?->exercise_id;
    }
    $choices = $canEdit ? Exercise::choices($keepId) : collect();

    return view('livewire.training-plan.show', [
      'workouts' => $workouts,
      'canEdit' => $canEdit,
      // Client plans log one client (MVP 10); group plans open the group log screen (MVP 11).
      'canLog' => $this->plan->isGroupPlan()
        ? $this->plan->group && $user->can('createForGroup', [\App\Models\WorkoutLog::class, $this->plan->group])
        : $this->plan->client && $user->can('createForClient', [\App\Models\WorkoutLog::class, $this->plan->client]),
      'status' => $this->plan->status(BusinessDate::today()),
      'choiceGroups' => Exercise::groupByCategory($choices),
      'selected' => $choices->firstWhere('id', (int) $this->form->exercise_id),
      'routines' => $canEdit ? $this->routineChoices() : collect(),
      'canViewExercises' => $user->can('view exercises'),
      'canViewTarget' => $this->plan->isGroupPlan()
        ? $user->can('view', $this->plan->group)
        : $user->can('view', $this->plan->client),
    ])->extends('layouts.app');
  }

  // --- Details ---------------------------------------------------------

  public function openDetailsModal(): void
  {
    $this->authorize('update', $this->plan);

    $this->resetValidation();
    $this->details->setPlan($this->plan);
  }

  public function saveDetails()
  {
    $this->authorize('update', $this->plan);

    $this->plan->forceFill($this->details->values())->save();

    session()->flash('success', 'Training plan saved.');

    return redirect()->route('training-plans.show', ['plan' => $this->plan->id]);
  }

  public function deletePlan()
  {
    $this->authorize('delete', $this->plan);

    $this->plan->delete();

    session()->flash('success', "Training plan \"{$this->plan->name}\" deleted.");

    return $this->plan->isGroupPlan()
      ? redirect()->route('training-groups.show', ['group' => $this->plan->training_group_id])
      : redirect()->route('clients.show', ['client' => $this->plan->client_id]);
  }

  // --- Workouts --------------------------------------------------------

  public function openWorkoutModal($workoutId = null): void
  {
    $this->authorize('update', $this->plan);

    $this->resetValidation();
    $this->workoutRoutineId = '';

    if ($workoutId) {
      $workout = $this->plan->workouts()->findOrFail($workoutId);
      $this->renamingWorkoutId = $workout->id;
      $this->workoutName = $workout->name;
    } else {
      $this->renamingWorkoutId = null;
      $this->workoutName = '';
    }
  }

  /** Suggests the routine's name for a new workout. */
  public function updatedWorkoutRoutineId(): void
  {
    if ($this->renamingWorkoutId === null && trim($this->workoutName) === '' && $this->workoutRoutineId !== '') {
      $this->workoutName = (string) $this->routineChoices()->firstWhere('id', (int) $this->workoutRoutineId)?->name;
    }
  }

  public function saveWorkout(PlanWorkouts $workouts)
  {
    $this->authorize('update', $this->plan);

    $this->workoutName = trim($this->workoutName);
    $this->validate([
      'workoutName' => ['required', 'string', 'min:1', 'max:' . self::WORKOUT_NAME_MAX],
      'workoutRoutineId' => ['nullable', 'integer'],
    ], [], ['workoutName' => 'workout name', 'workoutRoutineId' => 'routine']);

    if ($this->renamingWorkoutId) {
      $workouts->rename($this->plan, $this->renamingWorkoutId, $this->workoutName);
      session()->flash('success', 'Workout renamed.');
    } else {
      $routine = null;
      if ($this->workoutRoutineId !== '') {
        $routine = Routine::active()->find((int) $this->workoutRoutineId);
        if (! $routine || ! auth()->user()->can('view', $routine)) {
          throw ValidationException::withMessages(['workoutRoutineId' => 'Choose one of your active routines.']);
        }
      }
      $workouts->add($this->plan, $this->workoutName, $routine);
      session()->flash('success', $routine ? "Workout added with a copy of {$routine->name}." : 'Empty workout added.');
    }

    return redirect()->route('training-plans.show', ['plan' => $this->plan->id]);
  }

  public function moveWorkout($workoutId, int $direction, PlanWorkouts $workouts): void
  {
    $this->authorize('update', $this->plan);

    $workouts->move($this->plan, (int) $workoutId, $direction);
  }

  public function removeWorkout($workoutId, PlanWorkouts $workouts): void
  {
    $this->authorize('update', $this->plan);

    $workouts->remove($this->plan, (int) $workoutId);
  }

  // --- Workout exercises ----------------------------------------------

  public function openExerciseModal($workoutId, $planExerciseId = null): void
  {
    $this->authorize('update', $this->plan);

    $this->resetValidation();
    $workout = $this->plan->workouts()->findOrFail($workoutId);
    $this->workoutId = $workout->id;

    if ($planExerciseId) {
      $row = $workout->exercises()->with('sets')->findOrFail($planExerciseId);
      $this->planExerciseId = $row->id;
      $this->form->setRoutineExercise($row);
    } else {
      $this->planExerciseId = null;
      $this->form->reset();
    }
  }

  public function addSet(): void
  {
    $this->authorize('update', $this->plan);
    $this->form->addSet();
  }

  public function removeSet(int $index): void
  {
    $this->authorize('update', $this->plan);
    $this->form->removeSet($index);
  }

  public function saveExercise(PlanExercises $exercises)
  {
    $this->authorize('update', $this->plan);

    $workout = $this->plan->workouts()->findOrFail($this->workoutId);
    $row = $this->planExerciseId ? $workout->exercises()->findOrFail($this->planExerciseId) : null;

    $values = $this->form->values($row?->exercise_id);
    $exercises->save($this->plan, $workout->id, $row?->id, $values);

    session()->flash('success', $row ? 'Exercise updated.' : 'Exercise added.');

    return redirect()->route('training-plans.show', ['plan' => $this->plan->id]);
  }

  public function moveExercise($workoutId, $planExerciseId, int $direction, PlanExercises $exercises): void
  {
    $this->authorize('update', $this->plan);

    $exercises->move($this->plan, (int) $workoutId, (int) $planExerciseId, $direction);
  }

  public function removeExercise($workoutId, $planExerciseId, PlanExercises $exercises): void
  {
    $this->authorize('update', $this->plan);

    $exercises->remove($this->plan, (int) $workoutId, (int) $planExerciseId);
  }

  /** Active routines the user can see (own, or all with "manage all routines"; R33). */
  private function routineChoices()
  {
    $user = auth()->user();
    if (! $user->can('viewAny', Routine::class)) {
      return collect();
    }

    return Routine::active()
      ->with('owner:id,name')
      ->withCount('exercises')
      ->when(! $user->can('viewAll', Routine::class), fn ($q) => $q->ownedBy($user))
      ->orderBy('name')
      ->get(['id', 'name', 'owner_id']);
  }
}
