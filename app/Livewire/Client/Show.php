<?php

namespace App\Livewire\Client;

use App\Enums\ClientStatus;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\ClientNote;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\TrainingPlan;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipStatusResolver;
use App\Support\Navigation\Breadcrumbs;
use App\Support\Progress\AssessmentProgress;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Show extends Component
{
  use AuthorizesRequests;

  public Client $client;

  /** Optional reason typed in the Deactivate modal. */
  public string $inactiveReason = '';

  public function mount(Client $client): void
  {
    $this->authorize('view', $client);

    $this->client = $client;
  }

  public function render()
  {
    $user = auth()->user();
    $client = $this->client;
    $today = BusinessDate::today();

    $can = [
      'edit' => $user->can('update', $client),
      'progress' => $user->can('viewProgress', $client),
      'log' => $user->can('createForClient', [WorkoutLog::class, $client]),
      'memberships' => $user->can('viewAny', Membership::class),
      'payments' => $user->can('viewAny', PaymentRecord::class),
      'assessments' => $user->can('viewAny', BodyAssessment::class),
      'notes' => $user->can('viewAny', ClientNote::class),
      'messages' => $user->can('viewForClient', [ClientMessage::class, $client]),
      'plans' => $user->can('viewForClient', [TrainingPlan::class, $client]),
      'logs' => $user->can('viewForClient', [WorkoutLog::class, $client]),
    ];

    // Overview figures (C92): each one only when the user may see the card it summarises.
    $membership = null;
    if ($can['memberships']) {
      $memberships = $client->memberships()->get();
      $membership = [
        'status' => MembershipStatusResolver::forClient($memberships, $today),
        'current' => MembershipStatusResolver::currentFor($memberships, $today),
      ];
    }

    // The client's own current plan, else the next upcoming one.
    $plan = null;
    if ($can['plans']) {
      $plans = TrainingPlan::query()->where('client_id', $client->id)->withCount('workouts')->inDisplayOrder($today)->get();
      $plan = $plans->first(fn ($p) => $p->status($today) === TrainingPlan::STATUS_CURRENT)
        ?? $plans->sortBy('starts_on')->first(fn ($p) => $p->status($today) === TrainingPlan::STATUS_UPCOMING);
    }

    return view('livewire.client.show', [
      'can' => $can,
      'today' => $today,
      'membership' => $membership,
      'trainers' => $client->trainerAssignments()->current()->with('trainer.user:id,name')->get()
        ->map(fn ($a) => $a->trainer?->user?->name)->filter()->values(),
      'plan' => $plan,
      'progress' => $can['assessments']
        ? array_slice(AssessmentProgress::summary(AssessmentProgress::inPeriod($client, null)), 0, 4, true)
        : [],
      'recentLogs' => $can['logs']
        ? $client->workoutLogs()->with(['plan:id,training_group_id', 'plan.group:id,name'])->orderByDesc('performed_on')->orderByDesc('id')->take(3)->get()
        : collect(),
      'latestNote' => $can['notes'] ? $client->notes()->with('creator:id,name')->latest()->latest('id')->first() : null,
      'initials' => Breadcrumbs::initials($client->name),
    ])->extends('layouts.app');
  }

  /** Mark the client Inactive (decisions C27). History and memberships are untouched. */
  public function deactivate()
  {
    $this->authorize('update', $this->client);
    $this->validate(['inactiveReason' => 'nullable|string|max:255']);

    return $this->changeStatus(ClientStatus::Inactive, trim($this->inactiveReason) ?: null, 'Client marked as inactive.');
  }

  public function reactivate()
  {
    $this->authorize('update', $this->client);

    return $this->changeStatus(ClientStatus::Active, null, 'Client reactivated.');
  }

  private function changeStatus(ClientStatus $status, ?string $reason, string $message)
  {
    DB::transaction(function () use ($status, $reason) {
      $client = Client::whereKey($this->client->id)->lockForUpdate()->firstOrFail();
      if ($client->status === $status) {
        return; // already in that state (double click / second tab): nothing to record
      }
      $client->forceFill([
        'status' => $status,
        'status_changed_at' => now(),
        'status_changed_by' => auth()->id(),
        'inactive_reason' => $reason,
      ])->save();
    });

    session()->flash('success', $message);

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }
}
