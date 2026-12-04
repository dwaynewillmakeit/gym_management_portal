<?php

namespace App\Livewire\Client;

use App\Enums\ClientMembershipStatus;
use App\Enums\ClientStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Models\TrainerProfile;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipStatusResolver;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class All extends Component
{
  use WithPagination, AuthorizesRequests;

  public string $clientName = '';

  /** A ClientMembershipStatus value or ''. */
  #[Url(as: 'membership', except: '')]
  public string $membershipStatus = '';

  /** "active" (default), "inactive" or "all" (decisions C27: inactive hidden by default). */
  #[Url(as: 'status', except: 'active')]
  public string $clientStatus = 'active';

  /** A trainer profile id or '' (only applied for staff who can view trainers). */
  #[Url(as: 'trainer', except: '')]
  public string $trainerFilter = '';

  protected string $paginationTheme = 'bootstrap';

  public function mount(): void
  {
    $this->authorize('viewAny', Client::class);
  }

  public function updatingClientName(): void
  {
    $this->resetPage();
  }

  public function updatingMembershipStatus(): void
  {
    $this->resetPage();
  }

  public function updatingClientStatus(): void
  {
    $this->resetPage();
  }

  public function updatingTrainerFilter(): void
  {
    $this->resetPage();
  }

  public function render()
  {
    $user = auth()->user();
    $canSeeMemberships = $user->can('viewAny', Membership::class);
    // Trainers without "view clients" only ever see their own current clients (decisions C32).
    $onlyAssigned = ! $user->can('viewAll', Client::class);
    $canSeeTrainers = $user->can('viewAny', TrainerProfile::class);
    $trainerId = $canSeeTrainers && ctype_digit($this->trainerFilter) ? (int) $this->trainerFilter : null;
    $status = $canSeeMemberships ? ClientMembershipStatus::tryFrom($this->membershipStatus) : null;
    $today = BusinessDate::today();

    $clientStatus = ClientStatus::tryFrom($this->clientStatus);

    $clients = Client::where('name', 'like', '%' . $this->clientName . '%')
      // "all" (or anything unknown from the URL) shows everyone.
      ->when($clientStatus, fn ($q) => $q->where('status', $clientStatus->value))
      ->when($status, fn ($q) => $q->withMembershipStatus($status, $today))
      ->when($onlyAssigned, fn ($q) => $q->assignedTo($user))
      ->when($trainerId, fn ($q) => $q->withCurrentTrainer($trainerId))
      ->when($canSeeTrainers, fn ($q) => $q->with(['trainerAssignments' => fn ($a) => $a->current()->with('trainer.user:id,name')]))
      // Only non-cancelled memberships are needed to resolve status (one query for the page).
      ->when($canSeeMemberships, fn ($q) => $q->with(['memberships' => fn ($m) => $m->notCancelled()]))
      ->orderBy('name')
      ->paginate(10);

    $membershipInfo = [];
    if ($canSeeMemberships) {
      foreach ($clients as $client) {
        $membershipInfo[$client->id] = [
          'status' => MembershipStatusResolver::forClient($client->memberships, $today),
          'current' => MembershipStatusResolver::currentFor($client->memberships, $today),
        ];
      }
    }

    // Row action "Log" (C90): only where the user may log a workout for that client.
    $canLog = [];
    if ($user->can('manage workout logs')) {
      foreach ($clients as $client) {
        $canLog[$client->id] = $user->can('createForClient', [WorkoutLog::class, $client]);
      }
    }

    return view('livewire.client.all', [
      'clients' => $clients,
      'canLog' => $canLog,
      'canAdd' => $user->can('create', Client::class),
      'canSeeMemberships' => $canSeeMemberships,
      'membershipInfo' => $membershipInfo,
      'statuses' => ClientMembershipStatus::cases(),
      'onlyAssigned' => $onlyAssigned,
      'canSeeTrainers' => $canSeeTrainers,
      'trainers' => $canSeeTrainers
        ? TrainerProfile::with('user:id,name')->get()->sortBy(fn ($t) => [! $t->is_active, $t->user->name])
        : collect(),
    ])->extends("layouts.app");
  }
}
