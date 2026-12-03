{{-- Session list for the plan page. Expects $rows, $emptyText, $changeable, $canManage, $canLog, $canViewLogs, $cancellingId.
     Client plans load `log`; group plans load `logs.client` (one log per member, C58). --}}
<ul class="list-unstyled mb-0">
  @forelse($rows as $session)
    <li class="border-bottom pb-2 mb-2" wire:key="session-{{ $session->id }}">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <span class="fw-semibold">{{ $session->session_date->format('D, M d, Y') }}</span>
          <span class="ms-1">{{ $session->timeRange() }}</span>
          @if($session->isCancelled())
            <span class="badge bg-label-secondary ms-1">Cancelled</span>
          @elseif($session->isCompleted())
            <span class="badge bg-label-success ms-1">Completed</span>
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
          @if($session->plan->isGroupPlan() && $canViewLogs && $session->logs->isNotEmpty())
            <small class="d-block">
              Logged:
              @foreach($session->logs->sortBy('client.name') as $memberLog)
                @can('view', $memberLog)
                  <a href="{{ route('workout-logs.show', ['log' => $memberLog->id]) }}">{{ $memberLog->client?->name }}</a>{{ $loop->last ? '' : ',' }}
                @else
                  <span class="text-muted">{{ $memberLog->client?->name }}</span>{{ $loop->last ? '' : ',' }}
                @endcan
              @endforeach
            </small>
          @endif
        </div>
        <div class="text-nowrap">
          @if($session->plan->isGroupPlan())
            @if($canLog && $session->isGroupLoggable() && $cancellingId !== $session->id)
              <a href="{{ route('workout-logs.group-create', ['group' => $session->plan->training_group_id, 'session' => $session->id]) }}"
                 class="btn btn-sm {{ $session->isCompleted() ? 'btn-outline-primary' : 'btn-primary' }}">
                {{ $session->isCompleted() ? 'Log missed members' : 'Log group workout' }}
              </a>
            @endif
          @elseif($session->isCompleted() && $session->log && $canViewLogs)
            <a href="{{ route('workout-logs.show', ['log' => $session->log->id]) }}" class="btn btn-sm btn-outline-success">View log</a>
          @elseif($canLog && $session->isLoggable() && $cancellingId !== $session->id)
            <a href="{{ route('workout-logs.create', ['client' => $session->plan->client_id, 'session' => $session->id]) }}"
               class="btn btn-sm btn-primary">Log workout</a>
          @endif
        @if($changeable && $canManage && $session->isChangeable() && $cancellingId !== $session->id)
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sessionModal"
                    wire:click="openScheduleModal({{ $session->id }})">Reschedule</button>
            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="startCancel({{ $session->id }})">Cancel</button>
        @endif
        </div>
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
