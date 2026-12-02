<div class="mb-4">
  <div class="card">
    <h5 class="card-header">Trainers</h5>
    <div class="card-body">
      @if(session('trainer-status'))
        <div class="alert alert-success py-2">{{ session('trainer-status') }}</div>
      @endif

      <ul class="list-unstyled mb-0">
        @forelse($current as $assignment)
          <li class="border-bottom pb-3 mb-3" wire:key="assignment-{{ $assignment->id }}">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <div>
                @if($canViewTrainers)
                  <a href="{{ route('trainers.show', ['trainer' => $assignment->trainer_profile_id]) }}" class="fw-semibold">{{ $assignment->trainer->user->name }}</a>
                @else
                  <span class="fw-semibold">{{ $assignment->trainer->user->name }}</span>
                @endif
                <small class="text-muted d-block">Since {{ $assignment->started_on->format('M d, Y') }}</small>
              </div>
              @if($canAssign && $endingId !== $assignment->id)
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startEnding({{ $assignment->id }})">
                  End assignment
                </button>
              @endif
            </div>

            @if($endingId === $assignment->id)
              <form wire:submit="end" class="row g-2 mt-2">
                <div class="col-md-4">
                  <label for="end-on" class="form-label">End date</label>
                  <input type="date" id="end-on" class="form-control form-control-sm" wire:model="endOn" max="{{ $today }}">
                  @error('endOn') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-8">
                  <label for="end-reason" class="form-label">Reason (optional)</label>
                  <input type="text" id="end-reason" class="form-control form-control-sm" wire:model="endReason"
                         maxlength="{{ App\Models\ClientTrainerAssignment::END_REASON_MAX }}" placeholder="e.g. Programme finished">
                  @error('endReason') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-12 text-end">
                  <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelEnding">Cancel</button>
                  <button type="submit" class="btn btn-sm btn-secondary" wire:loading.attr="disabled" wire:target="end">
                    <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="end"></span>
                    End assignment
                  </button>
                </div>
              </form>
            @endif
          </li>
        @empty
          <li class="text-center text-muted py-3">No trainer assigned.</li>
        @endforelse
      </ul>

      @if($canAssign)
        @if(! $client->isActive())
          <div class="alert alert-secondary py-2 small mb-0">Reactivate this client to assign a trainer.</div>
        @elseif($trainerOptions->isEmpty())
          <p class="text-muted small mb-0">
            {{ $current->isEmpty() ? 'There are no active trainers to assign.' : 'All active trainers are already assigned to this client.' }}
          </p>
        @else
          <form wire:submit="assign" class="row g-2 align-items-end">
            <div class="col-md-6">
              <label for="assign-trainer" class="form-label">Assign a trainer</label>
              <select id="assign-trainer" class="form-select" wire:model="assignTrainerId">
                <option value="">Choose a trainer…</option>
                @foreach($trainerOptions as $option)
                  <option value="{{ $option->id }}">{{ $option->user->name }}{{ $option->specialties ? ' · '.$option->specialties : '' }}</option>
                @endforeach
              </select>
              @error('assignTrainerId') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="col-md-3">
              <label for="assign-start" class="form-label">Start date</label>
              <input type="date" id="assign-start" class="form-control" wire:model="assignStartedOn" max="{{ $today }}">
              @error('assignStartedOn') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="col-md-3 text-md-end">
              <button type="submit" class="btn btn-secondary" wire:loading.attr="disabled" wire:target="assign">
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="assign"></span>
                Assign
              </button>
            </div>
          </form>
        @endif
      @endif

      <div class="mt-4">
        <small class="text-muted d-block mb-1">Training groups</small>
        @forelse($groupMemberships as $membership)
          <span class="d-inline-block me-3 mb-1" wire:key="client-group-{{ $membership->id }}">
            @can('view', $membership->group)
              <a href="{{ route('training-groups.show', ['group' => $membership->training_group_id]) }}">{{ $membership->group->name }}</a>
            @else
              {{ $membership->group->name }}
            @endcan
            <small class="text-muted">since {{ $membership->joined_on->format('M d, Y') }}</small>
            @unless($membership->group->is_active)<span class="badge bg-label-secondary ms-1">Inactive group</span>@endunless
          </span>
        @empty
          <span class="text-muted small">Not in any training group.</span>
        @endforelse
      </div>

      @if($past->isNotEmpty())
        <details class="mt-4">
          <summary class="text-muted">Past trainers ({{ $past->count() }})</summary>
          <div class="table-responsive text-nowrap mt-2">
            <table class="table table-sm mb-0">
              <thead>
              <tr>
                <th>Trainer</th>
                <th>From</th>
                <th>To</th>
                <th>Reason</th>
              </tr>
              </thead>
              <tbody class="table-border-bottom-0">
              @foreach($past as $assignment)
                <tr wire:key="past-assignment-{{ $assignment->id }}">
                  <td>{{ $assignment->trainer->user->name }}</td>
                  <td>{{ $assignment->started_on->format('M d, Y') }}</td>
                  <td>{{ $assignment->ended_on->format('M d, Y') }}</td>
                  <td class="text-wrap">
                    {{ $assignment->end_reason ?: '—' }}
                    @if($assignment->ender)<small class="text-muted d-block">by {{ $assignment->ender->name }}</small>@endif
                  </td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>
        </details>
      @endif
    </div>
  </div>
</div>
