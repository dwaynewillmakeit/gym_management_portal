<?php

namespace App\Livewire\Trainer;

use App\Models\TrainerProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

/** Trainer profile with current clients and past assignments (read only). */
class Show extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public TrainerProfile $trainer;

  public function mount(TrainerProfile $trainer): void
  {
    $this->authorize('view', $trainer);

    $this->trainer = $trainer;
  }

  public function render()
  {
    $this->trainer->loadMissing('user:id,name,email,is_active');

    return view('livewire.trainer.show', [
      'current' => $this->trainer->currentAssignments()
        ->with('client:id,name,telephone,status')
        ->orderBy('started_on')->orderBy('id')
        ->get(),
      'past' => $this->trainer->assignments()->ended()
        ->with(['client:id,name', 'ender:id,name'])
        ->orderByDesc('ended_on')->orderByDesc('id')
        ->paginate(10, ['*'], 'pastPage'),
      'groups' => $this->trainer->groupAssignments()->current()
        ->with(['group' => fn ($g) => $g->withCount('currentMembers')])
        ->orderBy('started_on')->get(),
    ])->extends('layouts.app');
  }
}
