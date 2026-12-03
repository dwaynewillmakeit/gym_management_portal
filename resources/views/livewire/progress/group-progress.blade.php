@php use App\Support\Progress\AssessmentProgress; use App\Support\Assessments\Metrics; @endphp
<div>
  @include('livewire.progress.partials.assets')

  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
      <div>
        <h5 class="mb-1">Group progress: {{ $group->name }}</h5>
        <small class="text-muted">
          {{ $periodLabel }}{{ $start ? ' ('.$start->format('M d, Y').' – today)' : '' }}
          · {{ $rows->count() }} current {{ $rows->count() === 1 ? 'member' : 'members' }}
          · Printed {{ \App\Support\BusinessDate::today()->format('M d, Y') }}
        </small>
      </div>
      <div class="d-flex flex-wrap gap-2 d-print-none">
        <select class="form-select form-select-sm w-auto" wire:model.live="range" aria-label="Period">
          @foreach($periods as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
          <span class="tf-icons bx bx-printer"></span> Print
        </button>
        <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="btn btn-sm btn-outline-secondary">Back to group</a>
      </div>
    </div>
    <div class="table-responsive text-nowrap">
      <table class="table">
        <thead>
        <tr>
          <th>Member</th>
          @if($canAssessments)
            @foreach($metricKeys as $key)
              <th>{{ Metrics::labelWithUnit($key) }}<small class="d-block text-muted text-capitalize fw-normal">first → latest (change)</small></th>
            @endforeach
          @endif
          @if($canWorkouts)
            <th>Workouts</th>
            <th>Last workout</th>
          @endif
          <th class="d-print-none"></th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
          <tr wire:key="member-{{ $row->client->id }}">
            <td>
              {{ $row->client->name }}
              @unless($row->client->isActive())<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
            </td>
            @if($canAssessments)
              @foreach($metricKeys as $key)
                @php $m = $row->summary[$key] ?? null; @endphp
                <td>
                  @if($m === null)
                    <span class="text-muted">–</span>
                  @elseif($m['change'] === null)
                    {{ AssessmentProgress::display($m['latest']) }} <small class="text-muted">(one value)</small>
                  @else
                    {{ AssessmentProgress::display($m['first']) }} → {{ AssessmentProgress::display($m['latest']) }}
                    <span class="fw-semibold">({{ AssessmentProgress::display($m['change'], true) }})</span>
                  @endif
                </td>
              @endforeach
            @endif
            @if($canWorkouts)
              <td>{{ $row->workouts }}</td>
              <td>{{ $row->lastWorkout ? \Carbon\Carbon::parse($row->lastWorkout)->format('M d, Y') : '–' }}</td>
            @endif
            <td class="text-end d-print-none">
              @if($row->canOpen)
                <a href="{{ route('clients.progress', ['client' => $row->client->id, 'range' => $range]) }}" class="btn btn-sm btn-outline-primary">Progress</a>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-3">No current members you can see.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
