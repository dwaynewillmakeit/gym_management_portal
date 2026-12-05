{{-- Group name on the trainer page, linked when the user may open the group. Expects $row (a TrainingGroupTrainer). --}}
@can('view', $row->group)
  <a href="{{ route('training-groups.show', ['group' => $row->training_group_id]) }}">{{ $row->group->name }}</a>
@else
  {{ $row->group->name }}
@endcan
@unless($row->group->is_active)<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
