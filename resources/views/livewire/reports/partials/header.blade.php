{{-- Report page header card (C68–C69, R50; Stitch part 5): title, period, CSV and print, then the report pills. Expects $title, $current (route name), $reportPeriod and optional $currency (true shows the currency). --}}
@include('livewire.progress.partials.assets')
<div class="card mb-4">
  <div class="card-body pb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div>
        <h4 class="mb-1">{{ $title }}</h4>
        <span class="text-muted">
          {{ $reportPeriod->from->format('M d, Y') }} – {{ $reportPeriod->to->format('M d, Y') }}@if($currency ?? false) · Currency: {{ config('gym.currency') }}@endif
        </span>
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

    @php
      $reportLinks = collect([
        ['reports.financial', 'Financial', 'view-financial-report'],
        ['reports.memberships', 'Memberships', 'view-membership-report'],
        ['reports.training', 'Training', 'view-training-report'],
      ])->filter(fn ($r) => auth()->user()->can($r[2]));
    @endphp
    @if($reportLinks->count() > 1)
      <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3 d-print-none" aria-label="Reports">
        @foreach($reportLinks as [$route, $label])
          <li class="nav-item">
            <a class="nav-link text-nowrap px-2 px-sm-3 {{ $route === $current ? 'active' : '' }}" href="{{ route($route) }}" @if($route === $current) aria-current="page" @endif>{{ $label }}</a>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</div>

@if($reportPeriod->error)
  <div class="alert alert-warning py-2">{{ $reportPeriod->error }}</div>
@endif
