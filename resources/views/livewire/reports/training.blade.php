@php $tt = $report['totals']; @endphp
<div>
  @include('livewire.reports.partials.header', ['title' => 'Training Report', 'current' => 'reports.training'])

  <div class="row">
    @foreach([
      ['Sessions completed', $tt['completed'], 'A workout log was saved'],
      ['Past sessions not logged', $tt['missed'], 'Still scheduled after the date'],
      ['Sessions cancelled', $tt['cancelled'], 'Cancelled sessions dated in the period'],
      ['Sessions still to come', $tt['upcoming'], 'Scheduled from today on'],
      ['Workout logs', $tt['logs'], 'Logs dated in the period'],
      ['Clients logged', $tt['clientsLogged'], 'Different clients with a log'],
    ] as [$label, $value, $hint])
      <div class="col-6 col-md-4 col-xl-2 mb-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <h3 class="mb-1">{{ $value }}</h3>
            <span class="d-block">{{ $label }}</span>
            <small class="text-muted">{{ $hint }}</small>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="card mb-4">
    <h5 class="card-header">By trainer</h5>
    @if($chart)
      <div class="card-body pb-0">
        @include('livewire.progress.partials.chart', ['options' => $chart, 'key' => 'trn-' . $reportPeriod->fromDate() . '-' . $reportPeriod->toDate() . '-' . md5(json_encode($chart['series']))])
      </div>
    @endif
    <div class="table-responsive text-nowrap">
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
              {{ $t['name'] }}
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
    <div class="card-body pt-2"><small class="text-muted">Clients and groups are today's assignments. "Logs recorded" counts workout logs the trainer saved with a date in the period; the totals above include logs saved by any staff member.</small></div>
  </div>
</div>
