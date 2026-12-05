{{-- Client name on the trainer page, linked when the user may open the profile. Expects $assignment. --}}
@can('view', $assignment->client)
  <a href="{{ route('clients.show', ['client' => $assignment->client_id]) }}">{{ $assignment->client->name }}</a>
@else
  {{ $assignment->client->name }}
@endcan
@unless($assignment->client->isActive())
  <span class="badge {{ $assignment->client->status->badgeClass() }} ms-1">{{ $assignment->client->status->label() }}</span>
@endunless
