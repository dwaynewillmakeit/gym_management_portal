{{-- "Group" badge for a log saved from a group workout; links to the group when the user may open it. Expects $log with plan.group loaded. --}}
@if($group = $log->plan?->group)
  @can('view', $group)
    <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="badge bg-label-info ms-1" title="Group: {{ $group->name }}">Group</a>
  @else
    <span class="badge bg-label-info ms-1" title="Group: {{ $group->name }}">Group</span>
  @endcan
@endif
