<?php

namespace App\Livewire\Client;

use App\Enums\MembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipStatusResolver;
use Livewire\Component;
use Livewire\WithPagination;

/** Membership summary and history card on the client profile. */
class Memberships extends Component
{
  use WithPagination;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;

  public function mount(Client $client): void
  {
    $this->client = $client;
  }

  public function render()
  {
    $canView = auth()->user()->can('viewAny', Membership::class);
    $today = BusinessDate::today();
    $all = $canView ? $this->client->memberships()->get() : collect();
    $current = MembershipStatusResolver::currentFor($all, $today);

    return view('livewire.client.memberships', [
      'canView' => $canView,
      'today' => $today,
      'status' => MembershipStatusResolver::forClient($all, $today),
      'current' => $current,
      'upcoming' => $all->filter(fn ($m) => $m->status($today) === MembershipStatus::Upcoming && ! $m->is($current))->sortBy('start_date'),
      'history' => $canView
        ? $this->client->memberships()->with('payment')->orderByDesc('start_date')->orderByDesc('id')->paginate(5, ['*'], 'membershipPage')
        : null,
      'hasAny' => $all->isNotEmpty(),
      'canViewPayments' => auth()->user()->can('view payment records'),
    ]);
  }
}
