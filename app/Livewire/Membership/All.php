<?php

namespace App\Livewire\Membership;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Support\BusinessDate;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** All memberships with search, filters and sorting. Filters are kept in the URL. */
class All extends Component
{
  use WithPagination, AuthorizesRequests;

  public const SORTS = [
    'end_asc' => ['end_date', 'asc', 'Expiry date (soonest first)'],
    'end_desc' => ['end_date', 'desc', 'Expiry date (latest first)'],
    'start_desc' => ['start_date', 'desc', 'Start date (newest first)'],
    'created_desc' => ['created_at', 'desc', 'Recently recorded'],
  ];

  protected string $paginationTheme = 'bootstrap';

  #[Url(except: '')]
  public string $search = '';

  /** Plan id, 'legacy' or ''. */
  #[Url(except: '')]
  public string $plan = '';

  /** A MembershipStatus value, 'expiring' or ''. */
  #[Url(except: '')]
  public string $status = '';

  #[Url(except: '')]
  public string $startFrom = '';

  #[Url(except: '')]
  public string $startTo = '';

  #[Url(except: '')]
  public string $endFrom = '';

  #[Url(except: '')]
  public string $endTo = '';

  #[Url(except: 'start_desc')]
  public string $sort = 'start_desc';

  public function mount(): void
  {
    $this->authorize('viewAny', Membership::class);
  }

  public function updating($property): void
  {
    if ($property !== 'paginators') {
      $this->resetPage();
    }
  }

  public function clearFilters(): void
  {
    $this->reset(['search', 'plan', 'status', 'startFrom', 'startTo', 'endFrom', 'endTo', 'sort']);
    $this->resetPage();
  }

  public function render()
  {
    [$column, $direction] = self::SORTS[$this->sort] ?? self::SORTS['start_desc'];

    $memberships = Membership::query()
      ->with(['client:id,name,telephone,email'])
      ->when(trim($this->search) !== '', function ($q) {
        $term = '%' . trim($this->search) . '%';
        $q->whereHas('client', fn ($c) => $c->where('name', 'like', $term)
          ->orWhere('email', 'like', $term)
          ->orWhere('telephone', 'like', $term));
      })
      ->when($this->plan === 'legacy', fn ($q) => $q->whereNull('membership_plan_id'))
      ->when(ctype_digit($this->plan), fn ($q) => $q->where('membership_plan_id', (int) $this->plan))
      ->when($this->status === 'expiring', fn ($q) => $q->expiringSoonOn())
      ->when(MembershipStatus::tryFrom($this->status), fn ($q, $s) => $q->withStatus($s))
      ->when(BusinessDate::isValid($this->startFrom), fn ($q) => $q->where('start_date', '>=', $this->startFrom))
      ->when(BusinessDate::isValid($this->startTo), fn ($q) => $q->where('start_date', '<=', $this->startTo))
      ->when(BusinessDate::isValid($this->endFrom), fn ($q) => $q->where('end_date', '>=', $this->endFrom))
      ->when(BusinessDate::isValid($this->endTo), fn ($q) => $q->where('end_date', '<=', $this->endTo))
      ->orderBy($column, $direction)
      ->orderByDesc('id')
      ->paginate(15, ['*'], 'membershipPage');

    $filtered = trim($this->search) !== '' || $this->plan !== '' || $this->status !== ''
      || $this->startFrom !== '' || $this->startTo !== '' || $this->endFrom !== '' || $this->endTo !== '';

    return view('livewire.membership.all', [
      'memberships' => $memberships,
      'plans' => MembershipPlan::orderBy('name')->get(['id', 'name', 'is_active']),
      'filtered' => $filtered,
      'sorts' => self::SORTS,
      'canPurchase' => auth()->user()->can('purchase', Membership::class),
      'canRenew' => auth()->user()->can('renew memberships'),
    ])->extends('layouts.app');
  }
}
