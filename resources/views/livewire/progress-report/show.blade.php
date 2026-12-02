<div class="mb-5">
  <div class="card">
    <h5 class="card-header">Progress Report</h5>

    @if($canView)
      @can('create', App\Models\ProgressReport::class)
        <div class="text-end pe-5 mb-3">
          <button type="button" class="btn btn-secondary" data-bs-toggle="modal"
                  data-bs-target="#addEditProgressReportModal"
                  wire:click="openAddEditProgressReportModal">
            Add Progress
          </button>
        </div>
      @endcan

      <div class="table-responsive text-nowrap mb-5">
        <table class="table">
          <thead>
          <tr class="text-nowrap">
            <th>Date</th>
            <th>Weight</th>
            <th>Waist</th>
            <th>Thigh</th>
            <th>Leg</th>
            <th>Arm</th>
            <th>Bust</th>
            <th></th>
          </tr>
          </thead>
          <tbody>

          @forelse($progressReports as $progressReport)
            <tr>
              <td>{{$progressReport->date_for_humans}}</td>
              <td>{{$progressReport->weight}}</td>
              <td>{{$progressReport->waist}}</td>
              <td>{{$progressReport->thigh}}</td>
              <td>{{$progressReport->leg}}</td>
              <td>{{$progressReport->arm}}</td>
              <td>{{$progressReport->bust}}</td>
              <td>
                @can('update', $progressReport)
                  <button type="button" class="btn btn-primary"
                          data-bs-toggle="modal" data-bs-target="#addEditProgressReportModal"
                          wire:click="openAddEditProgressReportModal({{$progressReport->id}})">
                    Edit
                  </button>
                @endcan

                @can('delete', $progressReport)
                  <button type="button" class="btn btn-danger" data-bs-toggle="modal"
                          data-bs-target="#deleteProgressReportModal"
                          wire:key="delete-progress-report-{{$progressReport->id}}"
                          wire:click="openDeleteProgressReportModal({{ $progressReport->id }})">
                    Delete
                  </button>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center h3">No record found</td>
            </tr>
          @endforelse

          </tbody>
        </table>
        <p>{{ $progressReports->links() }}</p>
      </div>
    @else
      <h5 class="text-center text-secondary m-5">You don't have permission to view progress reports</h5>
    @endif
  </div>

  {{--  Delete Modal--}}
  <div class="modal fade" id="deleteProgressReportModal" tabindex="-1" aria-hidden="true" style="display: none;"
       wire:ignore.self>
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Delete Progress Report</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                  wire:click="closeDeleteProgressReportModal"></button>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to delete this progress report?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"
                  wire:click="closeDeleteProgressReportModal">Cancel
          </button>
          <button type="button" class="btn btn-danger" wire:click="delete({{$selectedProgressReportId}})">Delete
          </button>
        </div>
      </div>
    </div>
  </div>
  {{--  End Delete Modal--}}

  {{--  Add Edit Modal--}}
  <div class="modal fade" id="addEditProgressReportModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <form wire:submit.prevent="save">
          <div class="modal-header">
            <h5 class="modal-title">{{ $progressReport->exists ? 'Edit Progress Report' : 'Add Progress Report' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="progress-date" class="form-label">Date</label>
                  <input type="date" id="progress-date" class="form-control" wire:model="progressReport.date">
                  @error('progressReport.date') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
              @foreach(['weight' => 'Weight', 'waist' => 'Waist', 'thigh' => 'Thigh', 'leg' => 'Leg', 'arm' => 'Arm', 'bust' => 'Bust'] as $field => $label)
                <div class="col-md-6">
                  <div class="mb-3">
                    <label for="progress-{{ $field }}" class="form-label">{{ $label }}</label>
                    <input type="number" step="any" id="progress-{{ $field }}" class="form-control"
                           wire:model="progressReport.{{ $field }}" placeholder="{{ $label }}">
                    @error('progressReport.'.$field) <span class="text-danger">{{ $message }}</span> @enderror
                  </div>
                </div>
              @endforeach
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  {{--  End Add Edit Modal--}}
</div>
