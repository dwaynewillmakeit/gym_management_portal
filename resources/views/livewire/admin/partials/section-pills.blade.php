{{-- Administration section pills (Stitch part 6, C102). Expects $active: settings | audit | users | roles. Each pill shows only when the user may open that page; the row needs at least two. --}}
@php
  $user = auth()->user();
  $adminSections = collect([
    'settings' => ['Settings', 'settings.edit', $user->can('update', \App\Models\Setting::class)],
    'audit' => ['Audit Log', 'audit.index', $user->can('viewAny', \App\Models\AuditLog::class)],
    'users' => ['Users', 'users.all', $user->can('view user accounts')],
    'roles' => ['Roles', 'roles.all', $user->can('manage roles')],
  ])->filter(fn ($s) => $s[2]);
@endphp
@if($adminSections->count() > 1)
  <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3" aria-label="Administration sections">
    @foreach($adminSections as $key => [$label, $route])
      <li class="nav-item">
        <a class="nav-link text-nowrap px-2 px-sm-3 {{ $key === $active ? 'active' : '' }}" href="{{ route($route) }}" @if($key === $active) aria-current="page" @endif>{{ $label }}</a>
      </li>
    @endforeach
  </ul>
@endif
