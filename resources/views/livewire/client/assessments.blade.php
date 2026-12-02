@php use App\Support\Assessments\Metrics; @endphp
<div class="mb-4">
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Assessments</h5>
      @if($canView)
        @can('create', App\Models\BodyAssessment::class)
          <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                  data-bs-target="#addEditAssessmentModal" wire:click="openAddEditModal">
            Add Assessment
          </button>
        @endcan
      @endif
    </div>

    @if(! $canView)
      <h5 class="text-center text-secondary m-5">You don't have permission to view assessments</h5>
    @else
      @if($initial)
        <div class="card-body pb-0">
          <div class="table-responsive text-nowrap">
            <table class="table table-sm table-borderless mb-0">
              <thead>
              <tr>
                <th></th>
                @foreach($metrics as $key => $m)
                  <th>{{ Metrics::labelWithUnit($key) }}</th>
                @endforeach
              </tr>
              </thead>
              <tbody>
              <tr>
                <td class="text-muted">{{ $initial->is_initial ? 'Initial' : 'First' }} <small class="d-block">{{ $initial->assessed_on->format('M d, Y') }}</small></td>
                @foreach($metrics as $key => $m)
                  <td>{{ Metrics::format($key, $initial->$key) }}</td>
                @endforeach
              </tr>
              @if($latest)
                <tr>
                  <td class="text-muted">Latest <small class="d-block">{{ $latest->assessed_on->format('M d, Y') }}</small></td>
                  @foreach($metrics as $key => $m)
                    <td>
                      {{ Metrics::format($key, $latest->$key) }}
                      @if($initial->$key !== null && $latest->$key !== null)
                        @php $diff = round((float) $latest->$key - (float) $initial->$key, 2); @endphp
                        @if($diff != 0)
                          <small class="d-block text-muted">{{ $diff > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($diff, 2, '.', ''), '0'), '.') }}</small>
                        @endif
                      @endif
                    </td>
                  @endforeach
                </tr>
              @endif
              </tbody>
            </table>
          </div>
          <hr>
        </div>
      @endif

      <div class="card-body pt-2">
        <h6 class="text-muted">History</h6>
        <div class="table-responsive text-nowrap">
          <table class="table table-hover table-sm">
            <thead>
            <tr>
              <th>Date</th>
              @foreach($metrics as $key => $m)
                <th>{{ $m['label'] }}</th>
              @endforeach
              <th>Recorded by</th>
              <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($assessments as $a)
              <tr wire:key="assessment-{{ $a->id }}">
                <td>
                  {{ $a->assessed_on->format('M d, Y') }}
                  @if($a->is_initial)<span class="badge bg-label-info ms-1">Initial</span>@endif
                  @if($a->notes)<i class="bx bx-note text-muted ms-1" title="{{ $a->notes }}"></i>@endif
                  @if($a->legacy_unparsed)
                    <i class="bx bx-error-circle text-warning ms-1"
                       title="Original values that could not be converted: @foreach($a->legacy_unparsed as $field => $raw){{ $field }} &quot;{{ $raw }}&quot;{{ $loop->last ? '' : ', ' }}@endforeach"></i>
                  @endif
                </td>
                @foreach($metrics as $key => $m)
                  <td>{{ Metrics::format($key, $a->$key) }}</td>
                @endforeach
                <td>{{ $a->creator?->name ?? '—' }}</td>
                <td>
                  @can('update', $a)
                    <button type="button" class="btn btn-sm btn-icon btn-warning" title="Edit"
                            data-bs-toggle="modal" data-bs-target="#addEditAssessmentModal"
                            wire:click="openAddEditModal({{ $a->id }})">
                      <span class="tf-icons bx bx-edit"></span>
                    </button>
                  @endcan
                  @can('delete', $a)
                    <button type="button" class="btn btn-sm btn-icon btn-danger" title="Delete"
                            data-bs-toggle="modal" data-bs-target="#deleteAssessmentModal"
                            wire:click="openDeleteModal({{ $a->id }})">
                      <span class="tf-icons bx bx-trash"></span>
                    </button>
                  @endcan
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ count($metrics) + 3 }}" class="text-center text-muted py-4">No assessments recorded yet.</td>
              </tr>
            @endforelse
            </tbody>
          </table>
        </div>
        {{ $assessments->links() }}
        <small class="text-muted">Units: weight, muscle and bone in lb; waist, thigh, leg, arm and bust in inches.</small>
      </div>
    @endif
  </div>

  {{-- Delete modal --}}
  <div class="modal fade" id="deleteAssessmentModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Delete assessment</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" wire:click="closeDeleteModal"></button>
        </div>
        <div class="modal-body">
          <p class="mb-0">Delete this assessment from the client's history?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" wire:click="closeDeleteModal">Cancel</button>
          <button type="button" class="btn btn-danger" wire:click="delete" wire:loading.attr="disabled">Delete</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Add / edit modal --}}
  <div class="modal fade" id="addEditAssessmentModal" tabindex="-1" aria-hidden="true" role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
      <div class="modal-content">
        <form wire:submit="save">
          <div class="modal-header">
            <h5 class="modal-title">{{ $assessmentId ? 'Edit Assessment' : 'Add Assessment' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="assessment-date" class="form-label">Date</label>
                <input type="date" id="assessment-date" class="form-control" wire:model="form.assessed_on">
                @error('form.assessed_on') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
            </div>
            <p class="text-muted small mb-2">Enter only what was measured.</p>
            @error('form.values') <div class="text-danger mb-2">{{ $message }}</div> @enderror
            <div class="row">
              @foreach($metrics as $key => $m)
                <div class="col-6 col-md-4 mb-3" wire:key="assessment-input-{{ $key }}">
                  <label for="assessment-{{ $key }}" class="form-label">{{ Metrics::labelWithUnit($key) }}</label>
                  <input type="text" inputmode="decimal" id="assessment-{{ $key }}" class="form-control"
                         wire:model="form.values.{{ $key }}">
                  @error('form.values.'.$key) <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              @endforeach
            </div>
            <div class="mb-1">
              <label for="assessment-notes" class="form-label">Notes (optional)</label>
              <textarea id="assessment-notes" class="form-control" rows="2" maxlength="1000" wire:model="form.notes"></textarea>
              @error('form.notes') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
              <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="save"></span>
              Save
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
