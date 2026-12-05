@php $tt = $report['totals']; @endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Training Report', 'current' => 'reports.training'])

  <div class="row g-3 mb-4">
    @foreach([
      ['Sessions completed', $tt['completed'], 'A workout log was saved', 'bx-check-circle', 'success', 'text-success'],
      ['Past sessions not logged', $tt['missed'], 'Still scheduled after the date', 'bx-error-circle', 'warning', $tt['missed'] ? 'text-warning' : ''],
      ['Sessions cancelled', $tt['cancelled'], 'Cancelled sessions dated in the period', 'bx-calendar-x', 'danger', ''],
      ['Sessions still to come', $tt['upcoming'], 'Scheduled from today on', 'bx-calendar', 'info', ''],
      ['Workout logs', $tt['logs'], 'Logs dated in the period', 'bx-dumbbell', 'primary', ''],
      ['Clients logged', $tt['clientsLogged'], 'Different clients with a log', 'bx-group', 'primary', ''],
    ] as [$label, $value, $hint, $icon, $colour, $valueClass])
      <div class="col-6 col-md-4 col-xl-2">
        @include('livewire.reports.partials.kpi')
      </div>
    @endforeach
  </div>

  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">By trainer</h5>
      <small class="text-muted">Session outcomes and current assignments per trainer</small>
    </div>
    @if($chart)
      <div class="card-body pb-0">
        @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'trn-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
      </div>
    @endif
    <div class="table-responsive text-nowrap d-none d-md-block">
      <table class="table table-sm">
        <thead>
        <tr>
          <th>Trainer</th><th class="text-end">Current clients</th><th class="text-end">Current groups</th>
          <th class="text-end">Completed</th><th class="text-end">Not logged</th><th class="text-end">Cancelled</th><th class="text-end">To come</th>
          <th class="text-end">Logs recorded</th><th class="text-end">Clients logged</th>
        </tr>
        </thead>
        <tbody>
        @forelse($report['rows'] as $t)
          <tr wire:key="tr-{{ $t['id'] }}">
            <td>
              <span class="fw-semibold">{{ $t['name'] }}</span>
              @unless($t['active'])<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
            </td>
            <td class="text-end">{{ $t['clients'] }}</td>
            <td class="text-end">{{ $t['groups'] }}</td>
            <td class="text-end">{{ $t['completed'] }}</td>
            <td class="text-end {{ $t['missed'] ? 'text-warning' : '' }}">{{ $t['missed'] }}</td>
            <td class="text-end">{{ $t['cancelled'] }}</td>
            <td class="text-end">{{ $t['upcoming'] }}</td>
            <td class="text-end">{{ $t['logs'] }}</td>
            <td class="text-end">{{ $t['clientsLogged'] }}</td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-center text-muted py-3">No trainers yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    {{-- Phones: one card per trainer with the same figures. --}}
    <ul class="list-group list-group-flush d-md-none">
      @forelse($report['rows'] as $t)
        <li class="list-group-item" wire:key="tr-phone-{{ $t['id'] }}">
          <div class="d-flex justify-content-between align-items-center gap-2">
            <span class="fw-semibold">{{ $t['name'] }}@unless($t['active'])<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless</span>
            <small class="text-muted text-nowrap">{{ $t['clients'] }} {{ \Illuminate\Support\Str::plural('client', $t['clients']) }} · {{ $t['groups'] }} {{ \Illuminate\Support\Str::plural('group', $t['groups']) }}</small>
          </div>
          <small class="d-block">
            {{ $t['completed'] }} done ·
            <span class="{{ $t['missed'] ? 'text-warning' : '' }}">{{ $t['missed'] }} not logged</span> ·
            {{ $t['cancelled'] }} cancelled · {{ $t['upcoming'] }} to come
          </small>
          <small class="text-muted d-block">{{ $t['logs'] }} {{ \Illuminate\Support\Str::plural('log', $t['logs']) }} recorded · {{ $t['clientsLogged'] }} {{ \Illuminate\Support\Str::plural('client', $t['clientsLogged']) }} logged</small>
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-3">No trainers yet.</li>
      @endforelse
    </ul>
    <div class="card-body pt-2"><small class="text-muted">Clients and groups are today's assignments. "Logs recorded" counts workout logs the trainer saved with a date in the period; the totals above include logs saved by any staff member.</small></div>
  </div>
</div>
