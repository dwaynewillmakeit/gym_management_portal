{{-- Phone card on "My Clients" (C108): phone, emergency contact, icon buttons. Expects $client, $info and $action (row action or null). --}}
<div class="list-group-item py-3 d-flex justify-content-between align-items-center gap-3" wire:key="client-card-{{ $client->id }}">
  <div style="min-width: 0">
    <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="fw-semibold">{{ $client->name }}</a>
    @if($info)
      <span class="badge {{ $info['status']->badgeClass() }} ms-1">{{ $info['status']->label() }}</span>
    @elseif(! $client->isActive())
      <span class="badge {{ $client->status->badgeClass() }} ms-1">{{ $client->status->label() }}</span>
    @endif
    <small class="text-muted d-block">{{ collect([$info['current']?->plan_name ?? null, $client->telephone])->filter()->join(' · ') }}</small>
    @if($client->emergency_contact_name || $client->emergency_contact_number)
      <small class="text-muted d-block">Emergency: {{ $client->emergency_contact_name }}{{ $client->emergency_contact_name && $client->emergency_contact_number ? ' · ' : '' }}<span class="text-nowrap">{{ $client->emergency_contact_number }}</span></small>
    @endif
  </div>
  <div class="d-flex gap-2 flex-shrink-0">
    <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-icon btn-sm btn-outline-secondary" title="View profile" aria-label="View {{ $client->name }}">
      <span class="tf-icons bx bx-user"></span>
    </a>
    @if($action)
      <a href="{{ $action[2] }}" class="btn btn-icon btn-sm {{ $action[3] }}" title="{{ $action[1] }}" aria-label="{{ $action[1] }}: {{ $client->name }}">
        <span class="tf-icons bx {{ $action[4] }}"></span>
      </a>
    @endif
  </div>
</div>
