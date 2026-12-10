{{-- Trainer section pills at the bottom of a page header card (C108). Expects $active: dashboard | clients | schedule.
     Only for staff limited to their own clients ("view assigned clients" without "view clients");
     each link shows only when the user may open that page. --}}
@php
  $pillUser = auth()->user();
  $trainerSections = $pillUser->can('viewAny', \App\Models\Client::class) && ! $pillUser->can('viewAll', \App\Models\Client::class)
    ? array_filter([
      'dashboard' => [route('dashboard'), 'Dashboard'],
      'clients' => [route('clients.all'), 'My Clients'],
      'schedule' => $pillUser->can('viewAny', \App\Models\TrainingSession::class) ? [route('schedule.week'), 'Schedule'] : null,
    ])
    : [];
@endphp
@if($trainerSections)
  <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3" aria-label="Trainer sections">
    @foreach($trainerSections as $key => [$url, $label])
      <li class="nav-item">
        <a class="nav-link text-nowrap px-2 px-sm-3 {{ $active === $key ? 'active' : '' }}" href="{{ $url }}" @if($active === $key) aria-current="page" @endif>{{ $label }}</a>
      </li>
    @endforeach
  </ul>
@endif
