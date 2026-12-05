<div>
  {{-- Header card: back link, name, status (Stitch part 8). --}}
  <div class="card mb-4">
    <div class="card-body d-flex align-items-center gap-3">
      <a href="{{ route('exercises.all') }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="All exercises" aria-label="Back to all exercises">
        <span class="tf-icons bx bx-arrow-back"></span>
      </a>
      <div>
        <h4 class="mb-1">{{ $exercise->name }}</h4>
        @if($exercise->is_active)
          <span class="badge bg-label-success">Active</span>
        @else
          <span class="badge bg-label-secondary">Inactive</span>
        @endif
        <small class="ms-1 d-none d-sm-inline"><a href="{{ route('exercises.all') }}" class="text-muted">All exercises</a></small>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-6 col-lg-3">
          <small class="text-muted d-block mb-1">Category</small>
          <h6 class="mb-0">{{ $exercise->category->name }}</h6>
        </div>
        <div class="col-6 col-lg-3">
          <small class="text-muted d-block mb-1">Muscle group</small>
          <h6 class="mb-0">{{ $exercise->muscleGroup?->name ?? '—' }}</h6>
        </div>
        <div class="col-6 col-lg-3">
          <small class="text-muted d-block mb-1">Equipment</small>
          <h6 class="mb-0">{{ $exercise->equipment?->name ?? '—' }}</h6>
        </div>
        <div class="col-6 col-lg-3">
          <small class="text-muted d-block mb-1">Records</small>
          @foreach($exercise->measureLabels() as $label)
            <span class="badge bg-label-primary">{{ $label }}</span>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <h5 class="card-header">Instructions</h5>
    <div class="card-body">
      @if($exercise->instructions)
        <p class="mb-0" style="white-space: pre-line">{{ $exercise->instructions }}</p>
      @else
        <p class="text-muted mb-0">No instructions yet.</p>
      @endif
    </div>
    <div class="card-footer border-top">
      <small class="text-muted">
        Added {{ $exercise->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $exercise->creator ? ' by '.$exercise->creator->name : '' }}@if($exercise->updated_by) · last changed {{ $exercise->updated_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}{{ $exercise->updater ? ' by '.$exercise->updater->name : '' }}@endif
      </small>
    </div>
  </div>
</div>
