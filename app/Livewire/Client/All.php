<?php

namespace App\Livewire\Client;

use App\Enums\ClientMembershipStatus;
use App\Enums\ClientStatus;
use App\Models\Client;
use App\Models\Membership;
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

  public function render()
  {
    $canSeeMemberships = auth()->user()->can('viewAny', Membership::class);
    $status = $canSeeMemberships ? ClientMembershipStatus::tryFrom($this->membershipStatus) : null;
    $today = BusinessDate::today();

    $clientStatus = ClientStatus::tryFrom($this->clientStatus);

    $clients = Client::where('name', 'like', '%' . $this->clientName . '%')
      // "all" (or anything unknown from the URL) shows everyone.
      ->when($clientStatus, fn ($q) => $q->where('status', $clientStatus->value))
      ->when($status, fn ($q) => $q->withMembershipStatus($status, $today))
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

    return view('livewire.client.all', [
      'clients' => $clients,
      'canSeeMemberships' => $canSeeMemberships,
      'membershipInfo' => $membershipInfo,
      'statuses' => ClientMembershipStatus::cases(),
    ])->extends("layouts.app");
  }
}
