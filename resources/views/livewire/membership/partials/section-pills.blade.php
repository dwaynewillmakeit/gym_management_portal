{{-- Membership section pills at the bottom of a page header card (C100, C103). Expects $active: overview | all | plans.
     Each link shows only when the user may open that page; the pills show only when two or more are allowed. --}}
@php
  $canMemberships = auth()->user()->can('viewAny', \App\Models\Membership::class);
  $membershipSections = array_filter([
    'overview' => $canMemberships ? [route('memberships.overview'), 'Overview', 'Overview'] : null,
    'all' => $canMemberships ? [route('memberships.all'), 'All memberships', 'All (' . \App\Models\Membership::count() . ')'] : null,
    'plans' => auth()->user()->can('viewAny', \App\Models\MembershipPlan::class) ? [route('memberships.plans'), 'Membership plans', 'Plans'] : null,
  ]);
@endphp
@if(count($membershipSections) > 1)
  <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3" aria-label="Membership sections">
    @foreach($membershipSections as $key => [$url, $label, $short])
      <li class="nav-item">
        <a class="nav-link text-nowrap px-2 px-sm-3 {{ $active === $key ? 'active' : '' }}" href="{{ $url }}" @if($active === $key) aria-current="page" @endif><span class="d-none d-sm-inline">{{ $label }}</span><span class="d-sm-none">{{ $short }}</span></a>
      </li>
    @endforeach
  </ul>
@endif
