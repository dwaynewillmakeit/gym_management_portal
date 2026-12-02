{{-- Plans table. Expects $rows, $showGroup, $emptyText, $today. --}}
@php use App\Models\TrainingPlan; @endphp
<div class="table-responsive text-nowrap">
  <table class="table table-sm mb-0">
    <thead>
    <tr>
      <th>Plan</th>
      @if($showGroup)
        <th>Group</th>
      @endif
      <th>Dates</th>
      <th>Workouts</th>
      <th>Status</th>
    </tr>
    </thead>
    <tbody class="table-border-bottom-0">
    @forelse($rows as $plan)
      @php($status = $plan->status($today))
      <tr wire:key="plan-row-{{ $plan->id }}">
        <td>
          @can('view', $plan)
            <a href="{{ route('training-plans.show', ['plan' => $plan->id]) }}">{{ $plan->name }}</a>
          @else
            {{ $plan->name }}
          @endcan
        </td>
        @if($showGroup)
          <td>{{ $plan->group?->name }}</td>
        @endif
        <td>{{ $plan->starts_on->format('M d, Y') }} – {{ $plan->ends_on?->format('M d, Y') ?? 'no end date' }}</td>
        <td>{{ $plan->workouts_count }}</td>
        <td>
          <span class="badge {{ match($status) { TrainingPlan::STATUS_CURRENT => 'bg-label-success', TrainingPlan::STATUS_UPCOMING => 'bg-label-info', default => 'bg-label-secondary' } }}">{{ $status }}</span>
        </td>
      </tr>
    @empty
      <tr>
        <td colspan="{{ $showGroup ? 5 : 4 }}" class="text-center text-muted py-3">{{ $emptyText }}</td>
      </tr>
    @endforelse
    </tbody>
  </table>
</div>
