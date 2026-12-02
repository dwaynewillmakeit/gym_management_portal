<div>
  <div class="card">
    <h5 class="card-header">Membership Plans</h5>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-6">
          <input type="text" class="form-control" placeholder="Search plans" aria-label="Search plans"
                 wire:model.live.debounce.500ms="search">
        </div>
        <div class="col-md-3">
          <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
            <option value="">All plans</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="col-md-3 text-md-end">
          @can('create', App\Models\MembershipPlan::class)
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal"
                    data-bs-target="#addEditPlanModal" wire:click="openAddEditPlanModal">
              <span class="tf-icons bx bx-plus"></span> Add Plan
            </button>
          @endcan
        </div>
      </div>

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Name</th>
            <th>Duration</th>
            <th>Price (JMD)</th>
            <th>Expiry warning</th>
            <th>Memberships sold</th>
            <th>Status</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($plans as $plan)
            <tr wire:key="plan-{{ $plan->id }}">
              <td>
                {{ $plan->name }}
                @if($plan->description)
                  <small class="text-muted d-block text-wrap">{{ $plan->description }}</small>
                @endif
              </td>
              <td>{{ $plan->durationLabel() }}</td>
              <td>{{ \App\Support\Money::format($plan->price) }}</td>
              <td>{{ $plan->expiry_warning_days }} {{ \Illuminate\Support\Str::plural('day', $plan->expiry_warning_days) }}</td>
              <td>{{ $plan->memberships_count }}</td>
              <td>
                @if($plan->is_active)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>
                @can('update', $plan)
                  <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                          data-bs-target="#addEditPlanModal" wire:click="openAddEditPlanModal({{ $plan->id }})">
                    Edit
                  </button>
                  @if($plan->is_active)
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            wire:click="setActive({{ $plan->id }}, false)"
                            wire:confirm="Deactivate {{ $plan->name }}? It can no longer be sold, but existing memberships on this plan stay valid.">
                      Deactivate
                    </button>
                  @else
                    <button type="button" class="btn btn-sm btn-outline-success"
                            wire:click="setActive({{ $plan->id }}, true)">
                      Activate
                    </button>
                  @endif
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                {{ $search !== '' || $statusFilter !== '' ? 'No plans match your filters.' : 'No membership plans yet.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $plans->links() }}
  </div>

  {{--  Add Edit Plan Modal--}}
  <div class="modal fade" id="addEditPlanModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">{{ $planId ? 'Edit Membership Plan' : 'Add Membership Plan' }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form wire:submit="savePlan">
          <div class="modal-body">
            <div class="row">
              <div class="col-12 mb-3">
                <label for="plan-name" class="form-label">Name</label>
                <input type="text" id="plan-name" class="form-control" wire:model="form.name" placeholder="e.g. Monthly">
                @error('form.name') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-12 mb-3">
                <label for="plan-description" class="form-label">Description (optional)</label>
                <textarea id="plan-description" class="form-control" rows="2" wire:model="form.description"></textarea>
                @error('form.description') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="plan-unit" class="form-label">Duration unit</label>
                <select id="plan-unit" class="form-select" wire:model.live="form.duration_unit">
                  <option value="day">Day</option>
                  <option value="week">Week</option>
                  <option value="month">Month</option>
                </select>
                @error('form.duration_unit') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="plan-value" class="form-label">Number of units</label>
                <input type="number" min="1" id="plan-value" class="form-control" wire:model="form.duration_value">
                @error('form.duration_value') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="plan-price" class="form-label">Price (JMD)</label>
                <input type="text" inputmode="decimal" id="plan-price" class="form-control" wire:model="form.price" placeholder="0.00">
                @error('form.price') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="plan-warning" class="form-label">Expiry warning (days before end)</label>
                <input type="number" min="0" id="plan-warning" class="form-control" wire:model="form.expiry_warning_days">
                @error('form.expiry_warning_days') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-12 mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="plan-active" wire:model="form.is_active">
                  <label class="form-check-label" for="plan-active">Active (can be sold)</label>
                </div>
              </div>
              @if($planId)
                <div class="col-12">
                  <div class="alert alert-info mb-0">
                    Changing the price only affects new sales. Memberships already sold keep the price agreed at purchase.
                    Deactivating a plan stops new sales; existing memberships stay valid.
                  </div>
                </div>
              @endif
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="savePlan">
              <span wire:loading wire:target="savePlan" class="spinner-border spinner-border-sm me-1"></span>
              Save
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
