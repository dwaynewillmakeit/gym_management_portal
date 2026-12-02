@php use App\Models\TrainingPlan; @endphp
<div class="mb-4">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Training Plans</h5>
      @if($canCreate && $targetActive)
        <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#addTrainingPlanModal"
                wire:click="openAddModal">
          <span class="tf-icons bx bx-plus"></span> New Plan
        </button>
      @endif
    </div>
    <div class="card-body">
      @include('livewire.training-plan.partials.plan-table', ['rows' => $plans, 'showGroup' => false, 'emptyText' => 'No training plans yet.'])

      @if($client && $groupPlans->isNotEmpty())
        <h6 class="mt-4 mb-2">From training groups</h6>
        @include('livewire.training-plan.partials.plan-table', ['rows' => $groupPlans, 'showGroup' => true, 'emptyText' => ''])
      @endif
    </div>
  </div>

  @if($canCreate && $targetActive)
    <div class="modal fade" id="addTrainingPlanModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">New Training Plan for {{ $client?->name ?? $group?->name }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="save">
            <div class="modal-body">
              @include('livewire.training-plan.partials.plan-fields', ['model' => 'form', 'prefix' => 'new-plan'])
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
                Create plan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
