<div>
  @if(session('group-status'))
    <div class="alert alert-success py-2">{{ session('group-status') }}</div>
  @endif

  {{-- Header card (Stitch part 4): name, status, description, capacity and the page actions. --}}
  <div class="card mb-4">
    <div class="card-body">
      <a href="{{ route('training-groups.all') }}" class="small text-muted d-inline-flex align-items-center mb-2">
        <span class="bx bx-arrow-back me-1"></span>All groups
      </a>
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="flex-grow-1" style="min-width: 0;">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <h4 class="mb-0">{{ $group->name }}</h4>
            <span class="badge {{ $group->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $group->is_active ? 'Active' : 'Inactive' }}</span>
          </div>
          @if($group->description)
            <p class="text-muted mb-0" style="white-space: pre-line">{{ $group->description }}</p>
          @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
          @can('viewProgress', $group)
            <a href="{{ route('training-groups.progress', ['group' => $group->id]) }}" class="btn btn-sm btn-outline-secondary">
              <span class="tf-icons bx bx-line-chart me-1"></span>Progress
            </a>
          @endcan
          @if($canLog)
            <a href="{{ route('workout-logs.group-create', ['group' => $group->id]) }}" class="btn btn-sm btn-primary">
              <span class="tf-icons bx bx-dumbbell me-1"></span>Log group workout
            </a>
          @endif
        </div>
      </div>
      <div class="mt-3" style="max-width: 22rem;">
        <small class="text-muted text-uppercase fw-semibold d-block mb-1">Members</small>
        @include('livewire.training-group.partials.capacity', ['count' => $currentMembers->count()])
      </div>
      @unless($group->is_active)
        <div class="alert alert-secondary py-2 small mt-3 mb-0">This group is inactive: no one can be added, and its trainers don't see its members.</div>
      @endunless
    </div>
  </div>

  <div class="row">
    {{-- Trainers (after the members on phones) --}}
    <div class="col-lg-4 order-2 order-lg-1">
      <div class="card mb-4">
        <h5 class="card-header">Trainers <span class="badge bg-label-primary ms-1">{{ $currentTrainers->count() }}</span></h5>
        <div class="card-body">
          <ul class="list-unstyled mb-0">
            @forelse($currentTrainers as $row)
              <li class="border-bottom pb-3 mb-3" wire:key="group-trainer-{{ $row->id }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm flex-shrink-0">
                      <span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($row->trainer->user->name) }}</span>
                    </span>
                    <div>
                      @if($canViewTrainers)
                        <a href="{{ route('trainers.show', ['trainer' => $row->trainer_profile_id]) }}" class="fw-semibold">{{ $row->trainer->user->name }}</a>
                      @else
                        <span class="fw-semibold">{{ $row->trainer->user->name }}</span>
                      @endif
                      <small class="text-muted d-block">Since {{ $row->started_on->format('M d, Y') }}</small>
                    </div>
                  </div>
                  @if($canManage && $endingTrainerId !== $row->id)
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startEndingTrainer({{ $row->id }})">Remove</button>
                  @endif
                </div>
                @if($endingTrainerId === $row->id)
                  <form wire:submit="endTrainer" class="mt-2">
                    <label for="trainer-end-on" class="form-label">End date</label>
                    <input type="date" id="trainer-end-on" class="form-control form-control-sm" wire:model="trainerEndOn" max="{{ $today }}">
                    @error('trainerEndOn') <span class="text-danger">{{ $message }}</span> @enderror
                    <label for="trainer-end-reason" class="form-label mt-2">Reason (optional)</label>
                    <input type="text" id="trainer-end-reason" class="form-control form-control-sm" wire:model="trainerEndReason"
                           maxlength="{{ App\Models\TrainingGroupMember::REASON_MAX }}">
                    @error('trainerEndReason') <span class="text-danger">{{ $message }}</span> @enderror
                    <div class="text-end mt-2">
                      <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelEndingTrainer">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-secondary" wire:loading.attr="disabled" wire:target="endTrainer">Remove trainer</button>
                    </div>
                  </form>
                @endif
              </li>
            @empty
              <li class="text-center text-muted py-2">No trainer assigned.</li>
            @endforelse
          </ul>

          @if($canManage && $group->is_active)
            @if($trainerOptions->isEmpty())
              <p class="text-muted small mb-0">{{ $currentTrainers->isEmpty() ? 'There are no active trainers to assign.' : 'All active trainers already lead this group.' }}</p>
            @else
              <form wire:submit="assignTrainer" class="bg-lighter rounded p-3">
                <label for="group-trainer" class="form-label">Assign a trainer</label>
                <select id="group-trainer" class="form-select" wire:model="trainerId">
                  <option value="">Choose a trainer…</option>
                  @foreach($trainerOptions as $option)
                    <option value="{{ $option->id }}">{{ $option->user->name }}</option>
                  @endforeach
                </select>
                @error('trainerId') <span class="text-danger">{{ $message }}</span> @enderror
                <div class="d-flex gap-2 align-items-end mt-2">
                  <div class="flex-grow-1">
                    <label for="group-trainer-start" class="form-label">Start date</label>
                    <input type="date" id="group-trainer-start" class="form-control" wire:model="trainerStartedOn" max="{{ $today }}">
                  </div>
                  <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="assignTrainer">Assign</button>
                </div>
                @error('trainerStartedOn') <span class="text-danger">{{ $message }}</span> @enderror
              </form>
            @endif
          @endif

          @if($pastTrainers->isNotEmpty())
            <details class="mt-3">
              <summary class="text-muted">Past trainers ({{ $pastTrainers->count() }})</summary>
              <ul class="list-unstyled small mt-2 mb-0">
                @foreach($pastTrainers as $row)
                  <li class="mb-2" wire:key="past-group-trainer-{{ $row->id }}">
                    <span class="fw-semibold">{{ $row->trainer->user->name }}</span>,
                    {{ $row->started_on->format('M d, Y') }} – {{ $row->ended_on->format('M d, Y') }}
                    @if($row->end_reason)<span class="text-muted d-block">{{ $row->end_reason }}</span>@endif
                  </li>
                @endforeach
              </ul>
            </details>
          @endif
        </div>
      </div>
    </div>

    {{-- Members and plans (first on phones) --}}
    <div class="col-lg-8 order-1 order-lg-2">
      <div class="card mb-4">
        <h5 class="card-header">Members <span class="badge bg-label-primary ms-1">{{ $currentMembers->count() }}{{ $group->capacity ? ' / '.$group->capacity : '' }}</span></h5>
        <div class="card-body">
          @if($canManage && $group->is_active)
            @if($isFull)
              <div class="alert alert-warning py-2 small">This group is full. Remove a member or raise the capacity to add someone.</div>
            @else
              <div class="row g-2 mb-1">
                <div class="col-md-8">
                  <label for="member-search" class="form-label">Add a client</label>
                  <div class="input-group input-group-merge">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="text" id="member-search" class="form-control" placeholder="Name, email or phone"
                           wire:model.live.debounce.400ms="memberSearch" autocomplete="off">
                  </div>
                </div>
                <div class="col-md-4">
                  <label for="member-joined" class="form-label">Join date</label>
                  <input type="date" id="member-joined" class="form-control" wire:model="memberJoinedOn" max="{{ $today }}">
                </div>
              </div>
              <div wire:loading wire:target="memberSearch" class="small text-muted">Searching...</div>
              @error('memberSearch') <span class="text-danger d-block">{{ $message }}</span> @enderror
              @error('memberJoinedOn') <span class="text-danger d-block">{{ $message }}</span> @enderror
              @if($searchResults->isNotEmpty())
                <div class="list-group mt-2">
                  @foreach($searchResults as $result)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                            wire:key="member-result-{{ $result->id }}" wire:click="addMember({{ $result->id }})"
                            wire:loading.attr="disabled" wire:target="addMember">
                      <span>
                        <span class="fw-semibold">{{ $result->name }}</span>
                        <small class="text-muted ms-2">{{ $result->telephone }} {{ $result->email }}</small>
                      </span>
                      <span class="badge bg-label-primary"><i class="bx bx-plus"></i> Add</span>
                    </button>
                  @endforeach
                </div>
              @elseif(mb_strlen(trim($memberSearch)) >= 2)
                <p class="text-muted small mt-2 mb-0">No active clients found who aren't already in this group.</p>
              @endif
              <hr>
            @endif
          @endif

          @php $shownMembers = $memberLimit ? $currentMembers->take($memberLimit) : $currentMembers; @endphp

          {{-- Desktop / tablet: table --}}
          <div class="table-responsive text-nowrap d-none d-md-block">
            <table class="table table-hover table-sm">
              <thead>
              <tr>
                <th>Client</th>
                <th>Telephone</th>
                <th>Joined</th>
                @if($canManage)<th></th>@endif
              </tr>
              </thead>
              <tbody class="table-border-bottom-0">
              @forelse($shownMembers as $member)
                <tr wire:key="member-{{ $member->id }}">
                  <td>
                    @include('livewire.training-group.partials.member-name')
                  </td>
                  <td>{{ $member->client->telephone }}</td>
                  <td>{{ $member->joined_on->format('M d, Y') }}</td>
                  @if($canManage)
                    <td class="text-end">
                      @if($removingMemberId !== $member->id)
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startRemovingMember({{ $member->id }})">Remove</button>
                      @endif
                    </td>
                  @endif
                </tr>
                @if($removingMemberId === $member->id)
                  <tr wire:key="member-remove-{{ $member->id }}">
                    <td colspan="4" class="bg-lighter">
                      @include('livewire.training-group.partials.remove-member-form', ['idSuffix' => ''])
                    </td>
                  </tr>
                @endif
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted py-4">No members yet.</td>
                </tr>
              @endforelse
              </tbody>
            </table>
          </div>

          {{-- Phones: one row per member --}}
          <ul class="list-group list-group-flush d-md-none">
            @forelse($shownMembers as $member)
              <li class="list-group-item px-0" wire:key="member-card-{{ $member->id }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <div>
                    @include('livewire.training-group.partials.member-name')
                    <small class="text-muted d-block">{{ $member->client->telephone }} · Joined {{ $member->joined_on->format('M d') }}</small>
                  </div>
                  @if($canManage && $removingMemberId !== $member->id)
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startRemovingMember({{ $member->id }})">Remove</button>
                  @endif
                </div>
                @if($canManage && $removingMemberId === $member->id)
                  <div class="bg-lighter rounded px-2 mt-2">
                    @include('livewire.training-group.partials.remove-member-form', ['idSuffix' => '-phone'])
                  </div>
                @endif
              </li>
            @empty
              <li class="list-group-item px-0 text-center text-muted py-4">No members yet.</li>
            @endforelse
          </ul>

          @if($memberLimit && $currentMembers->count() > $memberLimit)
            <div class="d-flex justify-content-between align-items-center mt-2">
              <small class="text-muted">Showing {{ $memberLimit }} of {{ $currentMembers->count() }} members</small>
              <button type="button" class="btn btn-sm btn-link" wire:click="$set('showAllMembers', true)">Show all {{ $currentMembers->count() }}</button>
            </div>
          @endif

          @if($pastMembers->isNotEmpty())
            <details class="mt-3">
              <summary class="text-muted">Past members ({{ $pastMembers->count() }})</summary>
              <div class="table-responsive text-nowrap mt-2">
                <table class="table table-sm mb-0">
                  <thead>
                  <tr>
                    <th>Client</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Reason</th>
                  </tr>
                  </thead>
                  <tbody class="table-border-bottom-0">
                  @foreach($pastMembers as $member)
                    <tr wire:key="past-member-{{ $member->id }}">
                      <td>{{ $member->client->name }}</td>
                      <td>{{ $member->joined_on->format('M d, Y') }}</td>
                      <td>{{ $member->left_on->format('M d, Y') }}</td>
                      <td class="text-wrap">
                        {{ $member->left_reason ?: '—' }}
                        @if($member->leaver)<small class="text-muted d-block">by {{ $member->leaver->name }}</small>@endif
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

      @can('viewForGroup', [App\Models\TrainingPlan::class, $group])
        @livewire('training-plan.plans', ['group' => $group], key('group-plans-'.$group->id))
      @endcan
    </div>
  </div>
</div>
