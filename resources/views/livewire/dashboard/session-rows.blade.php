{{-- Dashboard session list. Expects $rows (list of ['session' => TrainingSession, 'action' => [label, url, primary] | null]) and $emptyText. --}}
<ul class="list-unstyled mb-0">
  @forelse($rows as ['session' => $session, 'action' => $action])
    <li class="d-flex justify-content-between align-items-start gap-2 border-bottom py-2" wire:key="dash-session-{{ $session->id }}">
      <div>
        <span class="fw-semibold {{ $session->isCancelled() ? 'text-decoration-line-through text-muted' : '' }}">{{ $session->timeRange() }}</span>
        <a href="{{ route('training-plans.show', ['plan' => $session->training_plan_id]) }}" class="ms-1">
          @if($session->plan->isGroupPlan())<span class="bx bx-group"></span>@else<span class="bx bx-user"></span>@endif
          {{ $session->plan->targetName() }}
        </a>
        @if($session->isCancelled())
          <span class="badge bg-label-secondary ms-1">Cancelled</span>
        @elseif($session->isCompleted())
          <span class="badge bg-label-success ms-1">Completed</span>
        @endif
        <small class="text-muted d-block">
          {{ $session->trainer?->user?->name }}{{ $session->workout ? ' · '.$session->workout->name : '' }}
        </small>
      </div>
      @if($action)
        <a href="{{ $action[1] }}" class="btn btn-sm text-nowrap {{ $action[2] ? 'btn-primary' : 'btn-outline-primary' }}">{{ $action[0] }}</a>
      @endif
    </li>
  @empty
    @if($emptyText)
      <li class="text-muted">{{ $emptyText }}</li>
    @endif
  @endforelse
</ul>
