@php use App\Models\TrainingSession; @endphp
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Sessions <span class="badge bg-label-primary ms-1">{{ $upcoming->where('status', TrainingSession::STATUS_SCHEDULED)->count() }} upcoming</span></h5>
    @if($canManage)
      <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#sessionModal"
              wire:click="openScheduleModal">
        <span class="tf-icons bx bx-calendar-plus"></span> Schedule
      </button>
    @endif
  </div>
  <div class="card-body">
    @error('sessions') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

    {{-- Redesign C96: the next two upcoming sessions, the rest behind "Show more". --}}
    @php
      $moreUpcoming = $upcoming->slice(2);
      $moreLabel = collect([
        $moreUpcoming->isNotEmpty() ? $moreUpcoming->count().' more upcoming' : null,
        $past->isNotEmpty() ? $past->count().' past '.\Illuminate\Support\Str::plural('session', $past->count()) : null,
      ])->filter()->join(' & ');
    @endphp
    <div x-data="{ more: false }">
      @include('livewire.training-session.partials.session-rows', ['rows' => $upcoming->take(2), 'emptyText' => 'No upcoming sessions.', 'changeable' => true])

      @if($moreLabel !== '')
        <div x-show="more" wire:ignore.self style="display: none">
          @include('livewire.training-session.partials.session-rows', ['rows' => $moreUpcoming, 'emptyText' => '', 'changeable' => true])
          @if($past->isNotEmpty())
            <h6 class="text-muted small text-uppercase mt-3 mb-2">Past sessions ({{ $past->count() }})</h6>
            @include('livewire.training-session.partials.session-rows', ['rows' => $past, 'emptyText' => '', 'changeable' => false])
          @endif
        </div>
        <button type="button" class="btn btn-sm btn-link px-0 mt-1" x-on:click="more = ! more">
          <i class="bx" :class="more ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
          <span x-text="more ? 'Show less' : @js('Show '.$moreLabel)">Show {{ $moreLabel }}</span>
        </button>
      @endif
    </div>
  </div>

  @if($canManage)
    <div class="modal fade" id="sessionModal" tabindex="-1" style="display: none;" aria-modal="true" role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ $editingId ? 'Reschedule Session' : 'Schedule Session' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="save">
            <div class="modal-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="session-workout" class="form-label">Workout (optional)</label>
                  <select id="session-workout" class="form-select" wire:model="workoutId">
                    <option value="">—</option>
                    @foreach($workouts as $workout)
                      <option value="{{ $workout->id }}">{{ $loop->iteration }}. {{ $workout->name }}</option>
                    @endforeach
                  </select>
                  @error('workoutId') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 mb-3">
                  <label for="session-trainer" class="form-label">Trainer</label>
                  <select id="session-trainer" class="form-select" wire:model="trainerId">
                    <option value="">Choose…</option>
                    @foreach($trainers as $trainer)
                      <option value="{{ $trainer->id }}">{{ $trainer->user->name }}</option>
                    @endforeach
                  </select>
                  @error('trainerId') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-4 mb-3">
                  <label for="session-date" class="form-label">Date</label>
                  <input type="date" id="session-date" class="form-control" wire:model="sessionDate"
                         min="{{ ($plan->starts_on->gt($today) ? $plan->starts_on : $today)->format('Y-m-d') }}"
                         @if($plan->ends_on) max="{{ $plan->ends_on->format('Y-m-d') }}" @endif>
                  @error('sessionDate') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-4 mb-3">
                  <label for="session-start" class="form-label">Start time</label>
                  <input type="time" id="session-start" class="form-control" wire:model="startTime" step="300">
                  @error('startTime') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-4 mb-3">
                  <label for="session-duration" class="form-label">Duration (minutes)</label>
                  <input type="number" id="session-duration" class="form-control" wire:model="duration"
                         min="{{ TrainingSession::DURATION_MIN }}" max="{{ TrainingSession::DURATION_MAX }}" step="5">
                  @error('duration') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                @unless($editingId)
                  <div class="col-md-4 mb-3">
                    <label for="session-repeat" class="form-label">Repeat weekly</label>
                    <select id="session-repeat" class="form-select" wire:model="repeatWeeks">
                      <option value="1">Don't repeat</option>
                      @for($w = 2; $w <= TrainingSession::REPEAT_MAX_WEEKS; $w++)
                        <option value="{{ $w }}">{{ $w }} weeks</option>
                      @endfor
                    </select>
                    @error('repeatWeeks') <span class="text-danger">{{ $message }}</span> @enderror
                    <small class="text-muted d-block">Same day and time each week; none after the plan ends.</small>
                  </div>
                @endunless
                <div class="{{ $editingId ? 'col-12' : 'col-md-8' }} mb-2">
                  <label for="session-notes" class="form-label">Notes (optional)</label>
                  <input type="text" id="session-notes" class="form-control" wire:model="notes" maxlength="{{ TrainingSession::NOTES_MAX }}"
                         placeholder="e.g. Meet at the squat rack">
                  @error('notes') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>

              @if($overlaps)
                <div class="alert alert-warning mt-3 mb-0">
                  <h6 class="alert-heading mb-1"><span class="bx bx-error"></span> This overlaps other sessions</h6>
                  <ul class="mb-2 ps-3">
                    @foreach($overlaps as $overlap)
                      <li>{{ $overlap }}</li>
                    @endforeach
                  </ul>
                  <small>Change the time, or save anyway if that's intended.</small>
                </div>
              @endif
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              @if($overlaps)
                <button type="button" class="btn btn-warning" wire:click="saveAnyway" wire:loading.attr="disabled" wire:target="saveAnyway">Save anyway</button>
              @endif
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
                {{ $overlaps ? 'Check again' : 'Save' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
