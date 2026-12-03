<div>
  @can('view', $client)
    <div class="row">
      <div class="col-md-4">
        <div class="card mb-4">
          <div class="card-body">
            <div class="row">
              <div class="col">
                <h5 class="card-title mb-1">{{$client->name}}</h5>
                <span class="badge {{ $client->status->badgeClass() }} mb-4">{{ $client->status->label() }}</span>
              </div>
              <div class="col text-end">
                @can('viewProgress', $client)
                  <a href="{{ route('clients.progress', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-primary mb-1">
                    <span class="tf-icons bx bx-line-chart"></span> Progress
                  </a>
                @endcan
                @can('edit clients')
                  <a href="{{route('clients.edit',['client'=>$client->id])}}"
                     class="btn btn-sm btn-outline-primary mb-1">Edit</a>
                @endcan
              </div>
            </div>

            @if(! $client->isActive())
              <div class="alert alert-secondary py-2 small mb-3">
                Inactive since {{ $client->status_changed_at?->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') ?? '—' }}
                @if($client->statusChanger) by {{ $client->statusChanger->name }}@endif.
                @if($client->inactive_reason)<br>Reason: {{ $client->inactive_reason }}@endif
              </div>
            @endif

            @can('edit clients')
              <div class="mb-3">
                @if($client->isActive())
                  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                          data-bs-target="#deactivateClientModal">
                    <i class="bx bx-user-x me-1"></i> Mark as inactive
                  </button>
                @else
                  <button type="button" class="btn btn-sm btn-outline-success" wire:click="reactivate"
                          wire:loading.attr="disabled" wire:confirm="Reactivate this client?">
                    <i class="bx bx-user-check me-1"></i> Reactivate
                  </button>
                @endif
              </div>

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
            @endcan

            <div class="card-subtitle text-muted mb-3">
              <div class="me-2">
                <small class="text-muted d-block mb-1">DOB</small>
                <h6 class="mb-0">{{$client->dob}}</h6>
              </div>
              <hr>
              <div class="me-2">
                <small class="text-muted d-block mb-1">Telephone</small>
                <h6 class="mb-0">{{$client->telephone}}</h6>
              </div>
              <hr>
              <div class="me-2">
                <small class="text-muted d-block mb-1">Address</small>
                <h6 class="mb-0">{{$client->street}}, {{$client->town}}, {{$client->parish}}</h6>
              </div>
              <hr>
              <div class="me-2">
                <small class="text-muted d-block mb-1">Email</small>
                <h6 class="mb-0">{{ $client->email ?: '—' }}</h6>
              </div>
              <hr>
              <div class="me-2">
                <small class="text-muted d-block mb-1">Emergency Contact</small>
                <h6 class="mb-0">{{$client->emergency_contact_name}}</h6>
                <h6 class="mb-0">{{$client->emergency_contact_number}}</h6>
              </div>
              <hr>
              <div class="me-2">
                <small class="text-muted d-block mb-1">Start Date</small>
                <h6 class="mb-0">{{$client->start_date}}</h6>
              </div>

            </div>


          </div>
        </div>
      </div>

      <div class="col">
        <div class="card mb-4">
          <div class="card-body">

            <div class="me-2">
              <small class="text-muted d-block mb-1">Is on Diet Plan</small>
              <h6 class="mb-0">{{$client->is_on_diet_plan?"Yes":"No"}}</h6>
            </div>
            <br>
            @if($client->is_on_diet_plan)
              <div class="me-2">
                <small class="text-muted d-block mb-1">Diet Plan</small>
                <h6 class="mb-0">{{$client->diet_plan_description}}</h6>
              </div>
            @endif
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Body Type</small>
              <h6 class="mb-0">{{$client->body_type}}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Workout plan</small>
              <h6 class="mb-0">{{$client->workout_plan}}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Target Areas</small>
              <h6 class="mb-0">{{$client->target_areas}}</h6>
            </div>
            <hr>
            <div class="me-2">
              <small class="text-muted d-block mb-1">Personal Training</small>
              <h6 class="mb-0">{{$client->personal_training}}</h6>
            </div>

          </div>
        </div>
      </div>

    </div>

    @livewire('client.memberships',['client'=>$client])
    @livewire('client.trainers',['client'=>$client])
    @can('viewForClient', [App\Models\TrainingPlan::class, $client])
      @livewire('training-plan.plans', ['client' => $client], key('client-plans-'.$client->id))
    @endcan
    @can('viewForClient', [App\Models\WorkoutLog::class, $client])
      @livewire('workout-log.client-logs', ['client' => $client], key('client-logs-'.$client->id))
    @endcan
    @livewire('client.assessments',['client'=>$client])
    @livewire('client.notes',['client'=>$client])
    @livewire('communication.client-messages', ['client' => $client], key('client-messages-'.$client->id))
    @livewire('client.payment',['client'=>$client])
  @else
    <h4 class="text-center text-secondary">You done have permission to view Client's records</h4>

  @endcan
</div>
