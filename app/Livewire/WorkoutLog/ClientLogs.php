<?php

namespace App\Livewire\WorkoutLog;

use App\Models\Client;
use App\Models\TrainingPlan;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Livewire\WithPagination;

/** "Workout Logs" card on the client profile (R42): recent logs and a Log Workout menu. */
class ClientLogs extends Component
{
  use AuthorizesRequests, WithPagination;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;

  public function mount(Client $client): void
  {
    $this->authorize('viewForClient', [WorkoutLog::class, $client]);

    $this->client = $client;
  }

  public function render()
  {
    $canCreate = auth()->user()->can('createForClient', [WorkoutLog::class, $this->client]);
    $today = BusinessDate::today();

    // Workouts of the client's current plans can be logged directly (C54).
    $plans = $canCreate
      ? TrainingPlan::where('client_id', $this->client->id)
        ->where('starts_on', '<=', $today->format('Y-m-d'))
        ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today->format('Y-m-d')))
        ->with('workouts:id,training_plan_id,name,position')
        ->orderBy('starts_on')
        ->get(['id', 'name'])
        ->filter(fn ($plan) => $plan->workouts->isNotEmpty())
      : collect();

    return view('livewire.workout-log.client-logs', [
      'logs' => $this->client->workoutLogs()
        ->withCount('exercises')
        ->with(['creator:id,name', 'session:id,status', 'plan:id,training_group_id', 'plan.group:id,name'])
        ->orderByDesc('performed_on')->orderByDesc('id')
        ->paginate(10, ['*'], 'logPage'),
      'canCreate' => $canCreate,
      'plans' => $plans,
    ]);
  }
}
