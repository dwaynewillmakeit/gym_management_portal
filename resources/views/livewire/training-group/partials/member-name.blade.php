{{-- Member name (linked when the user may open the client) with the client status when inactive. Expects $member. --}}
@can('view', $member->client)
  <a href="{{ route('clients.show', ['client' => $member->client_id]) }}" class="fw-semibold">{{ $member->client->name }}</a>
@else
  <span class="fw-semibold">{{ $member->client->name }}</span>
@endcan
@unless($member->client->isActive())
  <span class="badge {{ $member->client->status->badgeClass() }} ms-1">{{ $member->client->status->label() }}</span>
@endunless
