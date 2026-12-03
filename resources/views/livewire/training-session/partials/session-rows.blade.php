{{-- Session list for the plan page. Expects $rows, $emptyText, $changeable, $canManage, $cancellingId. --}}
<ul class="list-unstyled mb-0">
  @forelse($rows as $session)
    <li class="border-bottom pb-2 mb-2" wire:key="session-{{ $session->id }}">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <span class="fw-semibold">{{ $session->session_date->format('D, M d, Y') }}</span>
          <span class="ms-1">{{ $session->timeRange() }}</span>
          @if($session->isCancelled())
            <span class="badge bg-label-secondary ms-1">Cancelled</span>
          @elseif($session->series_id)
            <span class="badge bg-label-info ms-1" title="Part of a weekly series">Weekly</span>
          @endif
          <small class="text-muted d-block">
            {{ $session->trainer?->user?->name }}{{ $session->workout ? ' · '.$session->workout->name : '' }}{{ $session->notes ? ' · '.$session->notes : '' }}
          </small>
          @if($session->isCancelled())
            <small class="text-muted d-block">
              Cancelled{{ $session->canceller ? ' by '.$session->canceller->name : '' }}{{ $session->cancel_reason ? ': '.$session->cancel_reason : '' }}
            </small>
          @endif
        </div>
        @if($changeable && $canManage && $session->isChangeable() && $cancellingId !== $session->id)
          <div class="text-nowrap">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sessionModal"
                    wire:click="openScheduleModal({{ $session->id }})">Reschedule</button>
            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="startCancel({{ $session->id }})">Cancel</button>
          </div>
        @endif
      </div>
      @if($cancellingId === $session->id)
        <form wire:submit="cancel" class="mt-2">
          <label for="cancel-reason" class="form-label">Reason (optional)</label>
          <input type="text" id="cancel-reason" class="form-control form-control-sm" wire:model="cancelReason"
                 maxlength="{{ App\Models\TrainingSession::REASON_MAX }}" placeholder="e.g. Client unwell">
          @error('cancelReason') <span class="text-danger">{{ $message }}</span> @enderror
          <div class="text-end mt-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="stopCancel">Keep session</button>
            <button type="submit" class="btn btn-sm btn-danger" wire:loading.attr="disabled" wire:target="cancel">Cancel session</button>
          </div>
        </form>
      @endif
    </li>
  @empty
    @if($emptyText)
      <li class="text-center text-muted py-2">{{ $emptyText }}</li>
    @endif
  @endforelse
</ul>
