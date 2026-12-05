{{-- "2 of 3" targets met for one workout row (green only when all were met). Expects $row. --}}
@if($row['targets_set'] === 0)
  <span class="text-muted small text-nowrap">No targets</span>
@else
  <span class="badge {{ $row['targets_met'] === $row['targets_set'] ? 'bg-label-success' : 'bg-label-warning' }}">{{ $row['targets_met'] }} of {{ $row['targets_set'] }}</span>
@endif
