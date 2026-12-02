<div>
  <div class="card mb-4">
    <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
          <h5 class="card-title mb-1">{{ $exercise->name }}</h5>
          @if($exercise->is_active)
            <span class="badge bg-label-success">Active</span>
          @else
            <span class="badge bg-label-secondary">Inactive</span>
          @endif
        </div>
        <a href="{{ route('exercises.all') }}" class="btn btn-sm btn-outline-secondary">All exercises</a>
      </div>

      <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
          <small class="text-muted d-block mb-1">Category</small>
          <h6 class="mb-0">{{ $exercise->category->name }}</h6>
        </div>
        <div class="col-sm-6 col-lg-3">
          <small class="text-muted d-block mb-1">Muscle group</small>
          <h6 class="mb-0">{{ $exercise->muscleGroup?->name ?? '—' }}</h6>
        </div>
        <div class="col-sm-6 col-lg-3">
          <small class="text-muted d-block mb-1">Equipment</small>
          <h6 class="mb-0">{{ $exercise->equipment?->name ?? '—' }}</h6>
        </div>
        <div class="col-sm-6 col-lg-3">
          <small class="text-muted d-block mb-1">Records</small>
          @foreach($exercise->measureLabels() as $label)
            <span class="badge bg-label-primary">{{ $label }}</span>
          @endforeach
        </div>
      </div>
      <hr>
      <small class="text-muted d-block mb-1">Instructions</small>
      @if($exercise->instructions)
        <p class="mb-0" style="white-space: pre-line">{{ $exercise->instructions }}</p>
      @else
        <p class="text-muted mb-0">No instructions yet.</p>
      @endif
      <hr>
      <small class="text-muted">
        Added {{ $exercise->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $exercise->creator ? ' by '.$exercise->creator->name : '' }}@if($exercise->updated_by) · last changed {{ $exercise->updated_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $exercise->updater ? ' by '.$exercise->updater->name : '' }}@endif
      </small>
    </div>
  </div>
</div>
