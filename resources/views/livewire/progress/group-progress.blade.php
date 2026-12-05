@php use App\Support\Progress\AssessmentProgress; use App\Support\Assessments\Metrics; @endphp
<div>
  @include('livewire.progress.partials.assets')

  <div class="card mb-4">
    {{-- Header with a back link to the group (Stitch part 8); controls are not printed. --}}
    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-3">
      <div class="d-flex align-items-start gap-3" style="min-width: 0">
        <a href="{{ route('training-groups.show', ['group' => $group->id]) }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0 d-print-none" title="Back to group" aria-label="Back to group">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div style="min-width: 0">
          <h4 class="mb-1">Group progress: {{ $group->name }}</h4>
          <small class="text-muted">
            {{ $periodLabel }}<span class="d-none d-sm-inline">{{ $start ? ' ('.$start->format('M d, Y').' – today)' : '' }}</span>
            · {{ $rows->count() }} current {{ $rows->count() === 1 ? 'member' : 'members' }}
            <span class="d-none d-sm-inline d-print-inline">· Printed {{ \App\Support\BusinessDate::today()->format('M d, Y') }}</span>
          </small>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2 d-print-none">
        <select class="form-select form-select-sm w-auto" wire:model.live="range" aria-label="Period">
          @foreach($periods as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
        <button type="button" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block" onclick="window.print()">
          <span class="tf-icons bx bx-printer"></span> Print
        </button>
      </div>
    </div>

    {{-- Phones: one card per member with the changes only (not printed; the table prints). --}}
    <ul class="list-group list-group-flush d-md-none d-print-none" wire:loading.class="opacity-50">
      @forelse($rows as $row)
        <li class="list-group-item" wire:key="member-card-{{ $row->client->id }}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <span>
              <span class="fw-semibold d-block">{{ $row->client->name }}@unless($row->client->isActive())<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless</span>
              @if($canWorkouts)
                <small class="text-muted">{{ $row->workouts }} {{ $row->workouts === 1 ? 'workout' : 'workouts' }}{{ $row->lastWorkout ? ' · '.\Carbon\Carbon::parse($row->lastWorkout)->format('M d, Y') : '' }}</small>
              @endif
            </span>
            @if($row->canOpen)
              <a href="{{ route('clients.progress', ['client' => $row->client->id, 'range' => $range]) }}" class="btn btn-sm btn-outline-primary">Progress</a>
            @endif
          </div>
          @if($canAssessments)
            <div class="row g-2 mt-1">
              @foreach($metricKeys as $key)
                @php $m = $row->summary[$key] ?? null; $unit = Metrics::ALL[$key]['unit']; $suffix = $unit === '' || $unit === '%' ? $unit : ' '.$unit; @endphp
                <div class="col-4">
                  <small class="text-muted d-block">{{ Metrics::ALL[$key]['label'] }}</small>
                  @if($m === null)
                    <span class="text-muted">–</span>
                  @elseif($m['change'] === null)
                    <span>{{ AssessmentProgress::display($m['latest']) }}{{ $suffix }}</span>
                  @else
                    <span class="fw-semibold">{{ AssessmentProgress::display($m['change'], true) }}{{ $suffix }}</span>
                  @endif
                </div>
              @endforeach
            </div>
          @endif
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-3">No current members you can see.</li>
      @endforelse
    </ul>

    <div class="table-responsive text-nowrap d-none d-md-block d-print-block">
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
