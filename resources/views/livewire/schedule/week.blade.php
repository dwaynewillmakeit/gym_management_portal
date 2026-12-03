<div>
  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-0">Schedule</h5>
        <small class="text-muted">{{ $monday->format('M d') }} – {{ $sunday->format('M d, Y') }} · {{ $total }} {{ $total === 1 ? 'session' : 'sessions' }}</small>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group" role="group" aria-label="Week navigation">
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="previousWeek" title="Previous week" aria-label="Previous week">
            <span class="tf-icons bx bx-chevron-left"></span>
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="thisWeek">This week</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="nextWeek" title="Next week" aria-label="Next week">
            <span class="tf-icons bx bx-chevron-right"></span>
          </button>
        </div>
        <select class="form-select form-select-sm w-auto" wire:model.live="trainerFilter" aria-label="Filter by trainer">
          <option value="">All trainers</option>
          @foreach($trainers as $trainer)
            <option value="{{ $trainer->id }}">{{ $trainer->user->name }}{{ $trainer->is_active ? '' : ' (inactive)' }}</option>
          @endforeach
        </select>
        <div class="form-check form-switch mb-0">
          <input class="form-check-input" type="checkbox" id="show-cancelled" wire:model.live="showCancelled">
          <label class="form-check-label" for="show-cancelled">Show cancelled</label>
        </div>
      </div>
    </div>
    <div class="card-body">
      <p class="text-muted small mb-3">Sessions are scheduled from a client's or group's training plan.</p>
      <div class="row g-2" wire:loading.class="opacity-50">
        @foreach($days as $day)
          @php($key = $day->format('Y-m-d'))
          <div class="col-12 col-md-6 col-xl" wire:key="day-{{ $key }}">
            <div class="border rounded h-100 p-2 {{ $day->equalTo($today) ? 'border-primary' : '' }}">
              <div class="d-flex justify-content-between align-items-baseline mb-2">
                <span class="fw-semibold {{ $day->equalTo($today) ? 'text-primary' : '' }}">{{ $day->format('D') }}</span>
                <small class="text-muted">{{ $day->format('M d') }}</small>
              </div>
              @forelse($sessions->get($key, collect()) as $session)
                <a href="{{ route('training-plans.show', ['plan' => $session->training_plan_id]) }}"
                   class="d-block rounded p-2 mb-2 text-body {{ $session->isCancelled() ? 'bg-label-secondary text-decoration-line-through' : ($session->isCompleted() ? 'bg-label-success' : 'bg-label-primary') }}"
                   @if($session->isCompleted()) title="Completed" @endif
                   wire:key="week-session-{{ $session->id }}">
                  <small class="d-block fw-semibold">{{ $session->timeRange() }}</small>
                  <small class="d-block">
                    @if($session->plan->isGroupPlan())<span class="bx bx-group"></span>@else<span class="bx bx-user"></span>@endif
                    {{ $session->plan->targetName() }}
                  </small>
                  @if($session->workout)
                    <small class="d-block text-muted">{{ $session->workout->name }}</small>
                  @endif
                  <small class="d-block text-muted">{{ $session->trainer?->user?->name }}</small>
                </a>
              @empty
                <small class="text-muted">—</small>
              @endforelse
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
