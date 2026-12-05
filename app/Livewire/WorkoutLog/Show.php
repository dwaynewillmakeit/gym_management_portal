<?php

namespace App\Livewire\WorkoutLog;

use App\Actions\WorkoutLogs\SaveWorkoutLog;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/** One workout log: targets vs actuals per set, edit and delete (R42–R44). */
class Show extends Component
{
  use AuthorizesRequests;

  public WorkoutLog $log;

  public function mount(WorkoutLog $log): void
  {
    $this->authorize('view', $log);

    $this->log = $log;
  }

  public function render()
  {
    $this->log->load([
      'client:id,name', 'plan:id,name,training_group_id', 'plan.group:id,name', 'workout:id,name', 'session.trainer.user:id,name',
      'creator:id,name', 'updater:id,name', 'exercises.exercise.category:id,name', 'exercises.sets',
    ]);

    return view('livewire.workout-log.show', [
      'canManage' => auth()->user()->can('update', $this->log),
      // Deleting reschedules the session only when this is its last log (C60).
      'reschedulesSession' => $this->log->training_session_id !== null && $this->otherSessionLogs() === 0,
      'columns' => WorkoutLogExercise::COLUMNS,
    ])->extends('layouts.app');
  }

  public function deleteLog(SaveWorkoutLog $action)
  {
    $this->authorize('delete', $this->log);

    $clientId = $this->log->client_id;
    $reschedules = $this->log->training_session_id !== null && $this->otherSessionLogs() === 0;
    $action->delete($this->log);

    session()->flash('success', 'Workout log deleted.' . ($reschedules ? ' The session is scheduled again.' : ''));

    return $this->redirectRoute('clients.show', ['client' => $clientId]);
  }

  /** Other (not deleted) logs from the same session, e.g. other group members. */
  private function otherSessionLogs(): int
  {
    return WorkoutLog::where('training_session_id', $this->log->training_session_id)
      ->whereKeyNot($this->log->id)
      ->count();
  }
}
