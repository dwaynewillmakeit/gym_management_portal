<?php

namespace App\Livewire\Exercise;

use App\Models\Exercise;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

/** One exercise with its instructions (read only; edited from the list). */
class Show extends Component
{
  use AuthorizesRequests;

  public Exercise $exercise;

  public function mount(Exercise $exercise): void
  {
    $this->authorize('view', $exercise);

    $this->exercise = $exercise;
  }

  public function render()
  {
    $this->exercise->loadMissing(['category:id,name', 'muscleGroup:id,name', 'equipment:id,name', 'creator:id,name', 'updater:id,name']);

    return view('livewire.exercise.show')->extends('layouts.app');
  }
}
