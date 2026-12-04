{{-- Member count against capacity. Expects $group and $count (current members). Bar only when the group has a capacity. --}}
@php $full = $group->isFull($count); @endphp
<div class="d-flex justify-content-between align-items-center gap-2">
  <span class="fw-semibold">{{ $count }}{{ $group->capacity ? ' / '.$group->capacity : '' }}<span class="text-muted fw-normal">{{ $group->capacity ? '' : ' (no limit)' }}</span></span>
  @if($full)
    <span class="badge bg-label-warning">Full</span>
  @endif
</div>
@if($group->capacity)
  <div class="progress mt-1" style="height: 6px;" role="progressbar" aria-label="{{ $count }} of {{ $group->capacity }} places taken"
       aria-valuenow="{{ $count }}" aria-valuemin="0" aria-valuemax="{{ $group->capacity }}">
    <div class="progress-bar {{ $full ? 'bg-warning' : '' }}" style="width: {{ min(100, round($count * 100 / $group->capacity)) }}%"></div>
  </div>
@endif
