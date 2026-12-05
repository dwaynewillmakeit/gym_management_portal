{{-- Routine exercise name, linked when the user may open the catalogue. Expects $row and $canViewExercises. --}}
@if($canViewExercises)
  <a href="{{ route('exercises.show', ['exercise' => $row->exercise_id]) }}" class="fw-semibold">{{ $row->exercise->name }}</a>
@else
  <span class="fw-semibold">{{ $row->exercise->name }}</span>
@endif
@unless($row->exercise->is_active)
  <span class="badge bg-label-secondary">Inactive exercise</span>
@endunless
