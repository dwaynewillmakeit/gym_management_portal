{{-- All Memberships row actions, shared by the table and the phone cards. Expects $m, $s (its status) and $canRenew. --}}
<a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="btn btn-icon btn-sm btn-outline-secondary" title="View membership #{{ $m->id }}" aria-label="View membership #{{ $m->id }}">
  <span class="tf-icons bx bx-detail"></span>
</a>
@if($canRenew && $s !== \App\Enums\MembershipStatus::Cancelled)
  <a href="{{ route('memberships.renew', ['client' => $m->client_id]) }}" class="btn btn-sm btn-outline-primary">Renew</a>
@endif
