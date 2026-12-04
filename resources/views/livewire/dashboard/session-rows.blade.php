{{-- Dashboard session list. Expects $rows (list of ['session' => TrainingSession, 'action' => [label, url, primary] | null]), $emptyText and $nextId (the "next up" session, whose time and button stand out). --}}
<ul class="list-unstyled mb-0">
  @forelse($rows as ['session' => $session, 'action' => $action])
    @php $isNext = $session->id === ($nextId ?? null); @endphp
    <li class="d-flex justify-content-between align-items-center gap-2 border-bottom py-2" wire:key="dash-session-{{ $session->id }}">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="fw-semibold {{ $session->isCancelled() ? 'text-decoration-line-through text-muted' : ($isNext ? 'text-primary' : 'text-muted') }}">
            <span class="d-none d-sm-inline">{{ $session->timeRange() }}</span><span class="d-sm-none">{{ $session->start_time }}</span>
          </span>
          <a href="{{ route('training-plans.show', ['plan' => $session->training_plan_id]) }}" class="fw-semibold text-dark">{{ $session->plan->targetName() }}</a>
          @if($session->plan->isGroupPlan())
            <span class="badge bg-label-primary">Group</span>
          @else
            <span class="badge bg-label-secondary">1-on-1</span>
          @endif
          @if($session->isCancelled())
            <span class="badge bg-label-secondary">Cancelled</span>
          @elseif($session->isCompleted())
            <span class="badge bg-label-success">Completed</span>
          @elseif($isNext)
            <span class="badge bg-label-info d-none d-sm-inline-block">Next up</span>
          @endif
        </div>
        <small class="text-muted d-block">
          {{ $session->trainer?->user?->name }}{{ $session->workout ? ' · '.$session->workout->name : '' }}
        </small>
      </div>
      @if($action)
        <a href="{{ $action[1] }}" class="btn btn-sm text-nowrap {{ $action[2] && $isNext ? 'btn-primary' : 'btn-outline-primary' }}">
          <span class="d-none d-sm-inline">{{ $action[0] }}</span><span class="d-sm-none">{{ str_starts_with($action[0], 'View') ? 'View' : 'Log' }}</span>
        </a>
      @endif
    </li>
  @empty
    @if($emptyText)
      <li class="text-muted">{{ $emptyText }}</li>
    @endif
  @endforelse
</ul>
