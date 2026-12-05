@php
  use App\Support\Assessments\Metrics;
  use App\Support\Progress\AssessmentProgress;

  // Legacy client dates are plain strings; show them as "M d, Y" when they parse.
  $fmtDate = fn ($v) => $v ? rescue(fn () => \Carbon\Carbon::parse($v)->format('M d, Y'), $v, false) : '—';

  // Tabs (C92). The Overview and Training tabs are open to anyone who can see the profile;
  // the others only when the user may see at least one card on them.
  $tabs = array_filter([
    'overview' => ['Overview', 'bx-grid-alt', true],
    'training' => ['Training & Logs', 'bx-dumbbell', true],
    'assessments' => ['Assessments', 'bx-body', $can['assessments']],
    'membership' => ['Membership & Payments', 'bx-credit-card', $can['memberships'] || $can['payments']],
    'notes' => ['Notes & Messages', 'bx-message-square-detail', $can['notes'] || $can['messages']],
  ], fn ($t) => $t[2]);

  $current = $membership['current'] ?? null;
@endphp
<div x-data="{
       tab: 'overview',
       key: 'client-tab-{{ $client->id }}',
       allowed: @js(array_keys($tabs)),
       init() { const saved = sessionStorage.getItem(this.key); if (this.allowed.includes(saved)) this.tab = saved; },
       show(t) { this.tab = t; sessionStorage.setItem(this.key, t); window.scrollTo({ top: 0, behavior: 'smooth' }); }
     }">

  {{-- Header --}}
  <div class="card mb-4">
    <div class="card-body">
      <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-4">
        <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 0">
          <div class="avatar avatar-xl flex-shrink-0">
            <span class="avatar-initial rounded-circle bg-label-primary fs-3">{{ $initials }}</span>
          </div>
          <div style="min-width: 0">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h4 class="mb-0 text-truncate">{{ $client->name }}</h4>
              @if(! $client->isActive())
                <span class="badge {{ $client->status->badgeClass() }}">{{ $client->status->label() }} client</span>
              @endif
              @if($membership)
                <span class="badge {{ $membership['status']->badgeClass() }}" title="Membership status">
                  {{ $membership['status'] === \App\Enums\ClientMembershipStatus::None ? $membership['status']->label() : 'Membership: '.$membership['status']->label() }}
                </span>
              @endif
            </div>
            <div class="d-flex flex-wrap gap-3 text-muted small">
              @if($current)
                <span><i class="bx bx-id-card me-1"></i>{{ $current->plan_name }} · {{ $current->end_date->lt($today) ? 'ended' : 'ends' }} {{ $current->end_date->format('M d, Y') }}</span>
              @endif
              <span><i class="bx bx-user-pin me-1"></i>Trainer: {{ $trainers->isNotEmpty() ? $trainers->join(', ') : 'None assigned' }}</span>
              <span><i class="bx bx-calendar me-1"></i>Joined {{ $fmtDate($client->start_date) }}</span>
            </div>
          </div>
        </div>

        <div class="d-flex flex-wrap flex-xl-nowrap flex-shrink-0 gap-2">
          @if($can['messages'])
            <button type="button" class="btn btn-outline-secondary" @click="show('notes')">
              <i class="bx bx-message-square-dots me-1"></i> Message
            </button>
          @endif
          @if($can['edit'])
            <a href="{{ route('clients.edit', ['client' => $client->id]) }}" class="btn btn-outline-secondary">
              <i class="bx bx-edit-alt me-1"></i> Edit
            </a>
          @endif
          @if($can['progress'])
            <a href="{{ route('clients.progress', ['client' => $client->id]) }}" class="btn btn-outline-primary">
              <i class="bx bx-line-chart me-1"></i> Progress
            </a>
          @endif
          @if($can['log'])
            <a href="{{ route('workout-logs.create', ['client' => $client->id]) }}" class="btn btn-primary">
              <i class="bx bx-plus me-1"></i> Log Workout
            </a>
          @endif
        </div>
      </div>

      @if(! $client->isActive())
        <div class="alert alert-secondary py-2 small mt-3 mb-0">
          Inactive since {{ $client->status_changed_at?->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') ?? '—' }}
          @if($client->statusChanger) by {{ $client->statusChanger->name }}@endif.
          @if($client->inactive_reason) Reason: {{ $client->inactive_reason }}@endif
        </div>
      @endif
    </div>
  </div>

  {{-- Tab bar: scrolls sideways on phones --}}
  <div class="nav-align-top mb-4">
    <ul class="nav nav-pills flex-nowrap overflow-auto pb-1" role="tablist" style="white-space: nowrap">
      @foreach($tabs as $id => [$label, $icon])
        <li class="nav-item" role="presentation">
          <button type="button" class="nav-link" role="tab" :class="{ 'active': tab === '{{ $id }}' }"
                  :aria-selected="tab === '{{ $id }}'" @click="show('{{ $id }}')">
            <i class="bx {{ $icon }} me-1"></i> {{ $label }}
          </button>
        </li>
      @endforeach
    </ul>
  </div>

  {{-- Overview --}}
  {{-- wire:ignore.self: a Livewire re-render must not reset the visibility Alpine set. --}}
  <div x-show="tab === 'overview'" wire:ignore.self role="tabpanel">
    <div class="row g-4 mb-4">
      {{-- Contact & details --}}
      <div class="col-lg-4">
        <div class="card h-100">
          <h5 class="card-header">Contact &amp; Details</h5>
          <div class="card-body">
            <dl class="mb-0">
              <dt class="small text-muted fw-normal">Telephone</dt>
              <dd class="mb-3">{{ $client->telephone ?: '—' }}</dd>
              <dt class="small text-muted fw-normal">Email</dt>
              <dd class="mb-3 text-break">{{ $client->email ?: 'No email on file' }}</dd>
              <dt class="small text-muted fw-normal">Date of Birth</dt>
              <dd class="mb-3">{{ $fmtDate($client->dob) }}</dd>
              <dt class="small text-muted fw-normal">Address</dt>
              <dd class="mb-3">{{ collect([$client->street, $client->town, $client->parish])->filter()->join(', ') ?: '—' }}</dd>
              <dt class="small text-muted fw-normal">Emergency Contact</dt>
              <dd class="mb-0">
                {{ $client->emergency_contact_name ?: '—' }}
                @if($client->emergency_contact_number)<span class="d-block text-muted small">{{ $client->emergency_contact_number }}</span>@endif
              </dd>
            </dl>
          </div>
          @if($can['edit'])
            <div class="card-footer border-top pt-3">
              @if($client->isActive())
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#deactivateClientModal">
                  <i class="bx bx-user-x me-1"></i> Mark as inactive
                </button>
              @else
                <button type="button" class="btn btn-sm btn-outline-success" wire:click="reactivate"
                        wire:loading.attr="disabled" wire:confirm="Reactivate this client?">
                  <i class="bx bx-user-check me-1"></i> Reactivate
                </button>
              @endif
            </div>
          @endif
        </div>
      </div>

      {{-- Training profile --}}
      <div class="col-lg-4">
        <div class="card h-100">
          <h5 class="card-header">Training Profile</h5>
          <div class="card-body">
            <dl class="mb-0">
              <dt class="small text-muted fw-normal">Body Type</dt>
              <dd class="mb-3 text-capitalize">{{ $client->body_type === 'ecotomorph' ? 'ectomorph' : ($client->body_type ?: '—') }}</dd>
              <dt class="small text-muted fw-normal">Target Areas</dt>
              <dd class="mb-3">
                @forelse(collect(explode(',', (string) $client->target_areas))->map(fn ($t) => trim($t))->filter() as $area)
                  <span class="badge bg-label-primary me-1 mb-1">{{ $area }}</span>
                @empty
                  —
                @endforelse
              </dd>
              <dt class="small text-muted fw-normal">Diet Plan</dt>
              <dd class="mb-3">{{ $client->is_on_diet_plan ? ($client->diet_plan_description ?: 'Yes') : 'No' }}</dd>
              <dt class="small text-muted fw-normal">Workout Plan</dt>
              <dd class="mb-3">{{ $client->workout_plan ?: '—' }}</dd>
              <dt class="small text-muted fw-normal">Personal Training</dt>
              <dd class="mb-0">{{ $client->personal_training ?: '—' }}</dd>
            </dl>
          </div>
        </div>
      </div>

      {{-- Membership + active plan --}}
      <div class="col-lg-4 d-flex flex-column gap-4">
        @if($membership)
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="mb-0">Membership</h5>
              <span class="badge {{ $membership['status']->badgeClass() }}">{{ $membership['status']->label() }}</span>
            </div>
            <div class="card-body">
              @if($current)
                <h6 class="mb-1">{{ $current->plan_name }}</h6>
                <p class="text-muted small mb-3">{{ $current->start_date->format('M d, Y') }} – {{ $current->end_date->format('M d, Y') }}</p>
                @if($current->end_date->gte($today) && $current->start_date->lte($today))
                  @php $daysLeft = (int) $today->diffInDays($current->end_date); @endphp
                  <p class="small mb-3"><strong>{{ $daysLeft }}</strong> {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left</p>
                @endif
              @else
                <p class="text-muted small mb-3">No membership on record.</p>
              @endif
              <div class="d-flex flex-wrap gap-2">
                @if($client->isActive() && $current && auth()->user()->can('renew memberships'))
                  <a href="{{ route('memberships.renew', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-warning"><i class="bx bx-refresh me-1"></i> Renew</a>
                @elseif($client->isActive() && ! $current && auth()->user()->can('purchase memberships'))
                  <a href="{{ route('memberships.purchase', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-success"><i class="bx bx-cart-add me-1"></i> Sell membership</a>
                @endif
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="show('membership')">View history</button>
              </div>
            </div>
          </div>
        @endif

        @if($can['plans'])
          <div class="card">
            <h5 class="card-header">Active Training Plan</h5>
            <div class="card-body">
              @if($plan)
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                  <h6 class="mb-0">{{ $plan->name }}</h6>
                  <span class="badge {{ $plan->status($today) === \App\Models\TrainingPlan::STATUS_CURRENT ? 'bg-label-success' : 'bg-label-info' }}">{{ $plan->status($today) }}</span>
                </div>
                <p class="text-muted small mb-3">
                  {{ $plan->starts_on->format('M d, Y') }} – {{ $plan->ends_on?->format('M d, Y') ?? 'open-ended' }}
                  · {{ $plan->workouts_count }} {{ \Illuminate\Support\Str::plural('workout', $plan->workouts_count) }}
                </p>
                <a href="{{ route('training-plans.show', ['plan' => $plan->id]) }}" class="btn btn-sm btn-outline-primary">Open plan</a>
              @else
                <p class="text-muted small mb-3">No current or upcoming plan.</p>
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="show('training')">See plans</button>
              @endif
            </div>
          </div>
        @endif
      </div>
    </div>

    <div class="row g-4 mb-4">
      @if($can['assessments'])
        <div class="col-lg-6">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h5 class="mb-0">Progress Snapshot</h5>
              <button type="button" class="btn btn-sm btn-outline-primary" @click="show('assessments')">
                {{ auth()->user()->can('create', \App\Models\BodyAssessment::class) && $client->isActive() ? 'Add Assessment' : 'View assessments' }}
              </button>
            </div>
            <div class="card-body">
              @if($progress)
                <div class="row g-3">
                  @foreach($progress as $key => $row)
                    <div class="col-6">
                      <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">{{ Metrics::labelWithUnit($key) }}</small>
                        <span class="fs-5 fw-semibold">{{ AssessmentProgress::display($row['latest']) }}</span>
                        @if($row['change'] !== null)
                          <small class="text-muted ms-1">{{ AssessmentProgress::display($row['change'], true) }} since {{ $row['first_on']->format('M Y') }}</small>
                        @endif
                      </div>
                    </div>
                  @endforeach
                </div>
              @else
                <p class="text-muted small mb-0">No measurements recorded yet.</p>
              @endif
            </div>
          </div>
        </div>
      @endif

      @if($can['logs'] || $latestNote)
        <div class="col-lg-6">
          <div class="card h-100">
            @if($can['logs'])
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Workout Logs</h5>
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="show('training')">View history</button>
              </div>
              <ul class="list-group list-group-flush">
                @forelse($recentLogs as $log)
                  <li class="list-group-item d-flex justify-content-between align-items-center" wire:key="overview-log-{{ $log->id }}">
                    <span class="text-truncate me-2">
                      <a href="{{ route('workout-logs.show', ['log' => $log->id]) }}">{{ $log->name }}</a>
                      @include('livewire.workout-log.partials.group-badge')
                    </span>
                    <small class="text-muted text-nowrap">{{ $log->performed_on->format('M d, Y') }}</small>
                  </li>
                @empty
                  <li class="list-group-item text-muted small">No workouts logged yet.</li>
                @endforelse
              </ul>
            @endif
            @if($latestNote)
              <div class="card-body {{ $can['logs'] ? 'border-top' : '' }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h6 class="mb-0">Latest Note</h6>
                  <button type="button" class="btn btn-sm btn-link p-0" @click="show('notes')">All notes</button>
                </div>
                <p class="mb-1" style="white-space: pre-line">{{ \Illuminate\Support\Str::limit($latestNote->body, 240) }}</p>
                <small class="text-muted">
                  {{ $latestNote->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }} · {{ $latestNote->creator?->name ?? '—' }}
                </small>
              </div>
            @endif
          </div>
        </div>
      @endif
    </div>
  </div>

  {{-- Training & Logs --}}
  <div x-show="tab === 'training'" wire:ignore.self style="display: none" role="tabpanel">
    @livewire('client.trainers', ['client' => $client], key('client-trainers-'.$client->id))
    @if($can['plans'])
      @livewire('training-plan.plans', ['client' => $client], key('client-plans-'.$client->id))
    @endif
    @if($can['logs'])
      @livewire('workout-log.client-logs', ['client' => $client], key('client-logs-'.$client->id))
    @endif
  </div>

  @if(isset($tabs['assessments']))
    <div x-show="tab === 'assessments'" wire:ignore.self style="display: none" role="tabpanel">
      @livewire('client.assessments', ['client' => $client], key('client-assessments-'.$client->id))
    </div>
  @endif

  @if(isset($tabs['membership']))
    <div x-show="tab === 'membership'" wire:ignore.self style="display: none" role="tabpanel">
      @if($can['memberships'])
        @livewire('client.memberships', ['client' => $client], key('client-memberships-'.$client->id))
      @endif
      @if($can['payments'])
        @livewire('client.payment', ['client' => $client], key('client-payment-'.$client->id))
      @endif
    </div>
  @endif

  @if(isset($tabs['notes']))
    <div x-show="tab === 'notes'" wire:ignore.self style="display: none" role="tabpanel">
      @if($can['notes'])
        @livewire('client.notes', ['client' => $client], key('client-notes-'.$client->id))
      @endif
      @livewire('communication.client-messages', ['client' => $client], key('client-messages-'.$client->id))
    </div>
  @endif

  @if($can['edit'] && $client->isActive())
    <div class="modal fade" id="deactivateClientModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
      <div class="modal-dialog" role="document">
        <form class="modal-content" wire:submit="deactivate">
          <div class="modal-header">
            <h5 class="modal-title">Mark {{ $client->name }} as inactive</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="mb-3">Inactive clients are hidden from the client list and membership search. Their
              memberships, payments, assessments and notes are kept, and you can reactivate them at any time.</p>
            <label for="inactive-reason" class="form-label">Reason (optional)</label>
            <input type="text" id="inactive-reason" class="form-control" maxlength="255"
                   wire:model="inactiveReason" placeholder="e.g. Moved overseas">
            @error('inactiveReason') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-secondary" wire:loading.attr="disabled">
              <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="deactivate"></span>
              Mark as inactive
            </button>
          </div>
        </form>
      </div>
    </div>
  @endif
</div>
