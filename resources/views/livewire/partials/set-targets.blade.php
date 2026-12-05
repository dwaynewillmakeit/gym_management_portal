{{--
  Set targets of a routine or plan exercise, one line per set like the workout log page:
  a list on phones, a Set / measure table from md. Expects $row (with exercise and sets loaded).
--}}
@php
  $tracked = array_filter(\App\Models\WorkoutLogExercise::COLUMNS, fn ($flag) => $row->exercise?->{$flag}, ARRAY_FILTER_USE_KEY);
  $units = ['reps' => ' reps', 'weight' => ' lb', 'distance_m' => ' m'];
@endphp
<ul class="list-group list-group-flush d-md-none">
  @foreach($row->sets as $set)
    @php $targetText = collect($tracked)->map(fn ($c) => $set->{$c[1]} === null ? null : \App\Models\WorkoutLogExercise::display($c[1], $set->{$c[1]}) . ($units[$c[0]] ?? ''))->filter()->implode(' · '); @endphp
    <li class="list-group-item">
      <small class="text-muted d-block">Set {{ $set->set_number }}</small>
      <span class="fw-semibold">{{ $targetText ?: '–' }}</span>
    </li>
  @endforeach
</ul>
<div class="table-responsive text-nowrap d-none d-md-block">
  <table class="table table-sm mb-0">
    <thead>
    <tr>
      <th>Set</th>
      @foreach($tracked as [$column, $targetColumn, $label])
        <th>{{ $label }}</th>
      @endforeach
    </tr>
    </thead>
    <tbody>
    @foreach($row->sets as $set)
      <tr>
        <td>{{ $set->set_number }}</td>
        @foreach($tracked as [$column, $targetColumn, $label])
          <td class="fw-semibold">{{ \App\Models\WorkoutLogExercise::display($targetColumn, $set->{$targetColumn}) }}</td>
        @endforeach
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
