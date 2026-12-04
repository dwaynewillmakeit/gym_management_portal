{{-- Week schedule (C53, R39), redesigned (C97): legend, session popup, one day at a time on phones. --}}
<div x-data="{ s: {} }">
  <div class="card mb-4">
    <div class="card-header border-bottom">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
          <h5 class="mb-1">Weekly Schedule</h5>
          <small class="text-muted d-block">{{ $monday->format('M d') }} – {{ $sunday->format('M d, Y') }} · {{ $total }} {{ $total === 1 ? 'session' : 'sessions' }}</small>
          <small class="text-muted">Sessions are scheduled from a client's or group's training plan.</small>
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
      <div class="d-flex flex-wrap gap-3 small text-muted mt-3" aria-label="Legend">
        <span><span class="d-inline-block rounded bg-label-primary align-middle me-1" style="width: .75rem; height: .75rem"></span>Scheduled</span>
        <span><span class="d-inline-block rounded bg-label-success align-middle me-1" style="width: .75rem; height: .75rem"></span>Completed</span>
        @if($showCancelled)
          <span><span class="d-inline-block rounded bg-label-secondary align-middle me-1" style="width: .75rem; height: .75rem"></span>Cancelled</span>
        @endif
        <span><i class="bx bx-group align-middle me-1"></i>Group session</span>
      </div>
    </div>

    @php
      $cardClass = fn ($session) => $session->isCancelled()
        ? 'bg-label-secondary text-decoration-line-through'
        : ($session->isCompleted() ? 'bg-label-success' : 'bg-label-primary');
    @endphp

    {{-- Tablet / desktop: the whole week --}}
    <div class="card-body pt-4 d-none d-md-block">
      <div class="row g-2" wire:loading.class="opacity-50">
        @foreach($days as $day)
          @php($key = $day->format('Y-m-d'))
          <div class="col-md-6 col-xl" wire:key="day-{{ $key }}">
            <div class="border rounded h-100 p-2 {{ $day->equalTo($today) ? 'border-primary' : '' }}">
              <div class="d-flex justify-content-between align-items-baseline mb-2">
                <span class="fw-semibold {{ $day->equalTo($today) ? 'text-primary' : '' }}">{{ $day->format('D') }}{{ $day->equalTo($today) ? ' · Today' : '' }}</span>
                <small class="text-muted">{{ $day->format('M d') }}</small>
              </div>
              @forelse($sessions->get($key, collect()) as $session)
                <button type="button" class="btn d-block w-100 text-start rounded p-2 mb-2 {{ $cardClass($session) }}"
                        data-bs-toggle="modal" data-bs-target="#schedule-popup"
                        data-session="{{ json_encode($details[$session->id]) }}" x-on:click="s = JSON.parse($el.dataset.session)"
                        wire:key="week-session-{{ $session->id }}">
                  <small class="d-block fw-semibold">{{ $session->timeRange() }}</small>
                  <small class="d-block fw-semibold text-body">
                    <i class="bx {{ $session->plan->isGroupPlan() ? 'bx-group' : 'bx-user' }}"></i> {{ $session->plan->targetName() }}
                  </small>
                  @if($session->workout)
                    <small class="d-block text-muted">{{ $session->workout->name }}</small>
                  @endif
                  <small class="d-block text-muted">{{ $session->trainer?->user?->name }}</small>
                </button>
              @empty
                <small class="text-muted d-block text-center py-2">No sessions</small>
              @endforelse
            </div>
          </div>
        @endforeach
      </div>
    </div>

    {{-- Phones: day strip + that day's list. The picked day is kept per week in Alpine. --}}
    <div class="card-body pt-3 d-md-none"
         x-data="{ picked: {}, current() { return this.picked[this.$root.dataset.week] ?? this.$root.dataset.default } }"
         data-week="{{ $monday->format('Y-m-d') }}" data-default="{{ $defaultDay }}">
      <div class="d-flex gap-1 overflow-auto pb-2 mb-3" role="tablist" aria-label="Day">
        @foreach($days as $day)
          @php($key = $day->format('Y-m-d'))
          <button type="button" role="tab" wire:key="strip-{{ $key }}" wire:ignore.self
                  class="btn btn-sm flex-fill d-flex flex-column align-items-center px-2 py-1 {{ $day->equalTo($today) ? 'border-primary' : '' }}"
                  :class="current() === '{{ $key }}' ? 'btn-primary' : 'btn-outline-secondary'"
                  :aria-selected="current() === '{{ $key }}'"
                  x-on:click="picked[$root.dataset.week] = '{{ $key }}'">
            <small>{{ $day->format('D') }}</small>
            <span class="fw-semibold">{{ $day->format('d') }}</span>
          </button>
        @endforeach
      </div>

      @foreach($days as $day)
        @php($key = $day->format('Y-m-d'))
        <div wire:key="agenda-{{ $key }}" wire:ignore.self x-show="current() === '{{ $key }}'" @if($key !== $defaultDay) style="display: none" @endif>
          <h6 class="mb-3">{{ $day->format('D, M d') }} @if($day->equalTo($today))<span class="badge bg-label-primary ms-1">Today</span>@endif</h6>
          @forelse($sessions->get($key, collect()) as $session)
            @php($d = $details[$session->id])
            <div class="d-flex align-items-center gap-2 rounded p-2 mb-2 {{ $cardClass($session) }}" wire:key="agenda-session-{{ $session->id }}">
              <button type="button" class="btn p-0 text-start flex-grow-1 text-reset" style="min-width: 0"
                      data-bs-toggle="modal" data-bs-target="#schedule-popup"
                      data-session="{{ json_encode($d) }}" x-on:click="s = JSON.parse($el.dataset.session)">
                <small class="d-block fw-semibold">{{ $session->timeRange() }} · {{ $d['type'] }}</small>
                <span class="d-block fw-semibold text-body text-truncate">{{ $d['title'] }}</span>
                <small class="d-block text-muted text-truncate">{{ $d['workout'] }} · {{ $d['trainer'] }}</small>
              </button>
              @if($d['logUrl'] && $d['logLabel'] !== 'View log')
                <a href="{{ $d['logUrl'] }}" class="btn btn-sm btn-primary flex-shrink-0">Log</a>
              @endif
            </div>
          @empty
            <p class="text-muted text-center py-3 mb-0"><i class="bx bx-calendar-check d-block fs-3 mb-1"></i>No sessions</p>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>

  {{-- Session popup (C97): filled from the clicked card; links only when allowed (Week::popupDetails). --}}
  <div class="modal fade" id="schedule-popup" tabindex="-1" aria-hidden="true" aria-labelledby="schedule-popup-title" wire:ignore>
    <div class="modal-dialog modal-dialog-centered" style="max-width: 26rem" role="document">
      <div class="modal-content">
        <div class="modal-header align-items-start">
          <div>
            <span class="badge bg-label-primary mb-1" x-text="s.type"></span>
            <span class="badge mb-1" :class="{ 'bg-label-success': s.status === 'Completed', 'bg-label-secondary': s.status === 'Cancelled', 'bg-label-info': s.status === 'Scheduled' }" x-text="s.status"></span>
            <h5 class="modal-title" id="schedule-popup-title" x-text="s.title"></h5>
            <small class="text-muted" x-text="s.when"></small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <dl class="mb-0 small">
            <dt class="text-muted fw-normal">Plan</dt>
            <dd class="mb-2" x-text="s.plan"></dd>
            <dt class="text-muted fw-normal">Workout</dt>
            <dd class="mb-2" x-text="s.workout"></dd>
            <dt class="text-muted fw-normal">Trainer</dt>
            <dd class="mb-0" x-text="s.trainer"></dd>
            <template x-if="s.notes">
              <div><dt class="text-muted fw-normal mt-2">Notes</dt><dd class="mb-0" x-text="s.notes"></dd></div>
            </template>
          </dl>
        </div>
        <div class="modal-footer flex-wrap gap-2">
          <a class="btn btn-sm btn-outline-secondary" x-show="s.targetUrl" :href="s.targetUrl" x-text="s.targetLabel"></a>
          <a class="btn btn-sm btn-outline-primary" x-show="s.planUrl" :href="s.planUrl">Open plan</a>
          <a class="btn btn-sm btn-primary" x-show="s.logUrl" :href="s.logUrl"><i class="bx bx-dumbbell me-1"></i><span x-text="s.logLabel"></span></a>
        </div>
      </div>
    </div>
  </div>
</div>
