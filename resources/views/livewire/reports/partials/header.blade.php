{{-- Report page header: title, other reports, period filter, CSV and print (C68–C69, R50). Expects $title, $current (route name) and $reportPeriod. --}}
@include('livewire.progress.partials.assets')
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
  <div>
    <h4 class="py-2 mb-0">
      {{ $title }}
      <small class="text-muted fs-6">{{ $reportPeriod->from->format('M d, Y') }} – {{ $reportPeriod->to->format('M d, Y') }}</small>
    </h4>
    <div class="d-print-none">
      @foreach([
        ['reports.financial', 'Financial', 'view-financial-report'],
        ['reports.memberships', 'Memberships', 'view-membership-report'],
        ['reports.training', 'Training', 'view-training-report'],
      ] as [$route, $label, $ability])
        @can($ability)
          <a href="{{ route($route) }}" @class(['btn btn-sm me-1', 'btn-primary' => $route === $current, 'btn-outline-secondary' => $route !== $current])>{{ $label }}</a>
        @endcan
      @endforeach
    </div>
  </div>
  <div class="d-flex flex-wrap align-items-end gap-2 d-print-none">
    <div>
      <label for="report-period" class="form-label mb-1">Period</label>
      <select id="report-period" class="form-select form-select-sm" wire:model.live="period">
        @foreach(\App\Support\Reports\ReportPeriod::PRESETS as $key => $label)
          <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
      </select>
    </div>
    @if($period === 'custom')
      <div>
        <label for="report-from" class="form-label mb-1">From</label>
        <input type="date" id="report-from" class="form-control form-control-sm" wire:model.live="from">
      </div>
      <div>
        <label for="report-to" class="form-label mb-1">To</label>
        <input type="date" id="report-to" class="form-control form-control-sm" wire:model.live="to">
      </div>
    @endif
    <button type="button" class="btn btn-sm btn-outline-primary" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">
      <i class="bx bx-download me-1"></i>CSV
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bx bx-printer me-1"></i>Print</button>
    <span wire:loading class="spinner-border spinner-border-sm text-muted mb-2" role="status"></span>
  </div>
</div>

@if($reportPeriod->error)
  <div class="alert alert-warning py-2">{{ $reportPeriod->error }}</div>
@endif
