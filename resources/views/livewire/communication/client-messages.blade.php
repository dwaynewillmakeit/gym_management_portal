<div>
  @if($canView)
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Messages</h5>
        @if($canSend)
          @livewire('communication.compose', ['client' => $client, 'type' => 'message'], key('compose-message-' . $client->id))
        @endif
      </div>
      <div class="table-responsive text-nowrap">
        <table class="table table-sm">
          <thead><tr><th>Date</th><th>Type</th><th>Sent to</th><th>Subject / message</th><th>Status</th></tr></thead>
          <tbody>
          @forelse($messages as $m)
            @php [$statusLabel, $statusClass] = $m->statusBadge(); @endphp
            <tr wire:key="msg-{{ $m->id }}">
              @php $at = $m->created_at->copy()->setTimezone(config('gym.timezone')); @endphp
              <td>
                {{ $at->format('M d, Y') }}
                <small class="text-muted d-block">{{ $at->format('g:i A') }} · {{ $m->creator?->name ?? '–' }}</small>
              </td>
              <td>{{ $m->typeLabel() }}</td>
              <td>
                <span class="tf-icons bx {{ $m->channel === 'whatsapp' ? 'bxl-whatsapp text-success' : 'bx-envelope' }}"></span>
                {{ $m->recipient }}
              </td>
              <td class="text-wrap" style="min-width: 220px;">
                @if($m->subject)<span class="fw-semibold d-block">{{ $m->subject }}</span>@endif
                <small class="text-muted">{{ \Illuminate\Support\Str::limit($m->body, 90) }}</small>
                @if($m->attachment)<small class="d-block"><span class="tf-icons bx bx-paperclip"></span> {{ $m->attachment }}</small>@endif
              </td>
              <td>
                <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
                @if($m->error && $m->status === 'failed')<small class="d-block text-danger text-wrap" style="max-width: 200px;">{{ \Illuminate\Support\Str::limit($m->error, 80) }}</small>@endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-3">No messages yet.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
      @if($messages->hasPages())
        <div class="card-body py-2">{{ $messages->links() }}</div>
      @endif
    </div>
  @endif
</div>
