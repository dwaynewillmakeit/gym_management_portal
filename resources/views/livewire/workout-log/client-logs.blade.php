<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0">Workout Logs <span class="badge bg-label-primary ms-1">{{ $logs->total() }}</span></h5>
    @if($canCreate)
      <div class="dropdown">
        <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="tf-icons bx bx-edit"></span> Log Workout
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          @foreach($plans as $plan)
            <li><h6 class="dropdown-header">{{ $plan->name }}</h6></li>
            @foreach($plan->workouts as $workout)
              <li><a class="dropdown-item" href="{{ route('workout-logs.create', ['client' => $client->id, 'workout' => $workout->id]) }}">{{ $workout->name }}</a></li>
            @endforeach
            <li><hr class="dropdown-divider"></li>
          @endforeach
          <li><a class="dropdown-item" href="{{ route('workout-logs.create', ['client' => $client->id]) }}">Blank workout</a></li>
        </ul>
      </div>
    @endif
  </div>
  <div class="table-responsive text-nowrap">
    <table class="table">
      <thead>
      <tr>
        <th>Date</th>
        <th>Workout</th>
        <th>Exercises</th>
        <th>Logged by</th>
      </tr>
      </thead>
      <tbody class="table-border-bottom-0">
      @forelse($logs as $log)
        <tr wire:key="client-log-{{ $log->id }}">
          <td>{{ $log->performed_on->format('M d, Y') }}</td>
          <td>
            <a href="{{ route('workout-logs.show', ['log' => $log->id]) }}">{{ $log->name }}</a>
            @include('livewire.workout-log.partials.group-badge')
            @if($log->training_session_id)<span class="badge bg-label-success ms-1">Session</span>@endif
          </td>
          <td>{{ $log->exercises_count }}</td>
          <td>{{ $log->creator?->name }}</td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-center text-muted py-3">No workouts logged yet.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($logs->hasPages())
    <div class="card-footer">{{ $logs->links() }}</div>
  @endif
</div>
