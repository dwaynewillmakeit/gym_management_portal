{{-- Add / edit group modal for TrainingGroup\All (`form`, `groupId`, `save`). --}}
<div class="modal fade" id="addEditGroupModal" tabindex="-1" style="display: none;" aria-modal="true"
     role="dialog" wire:ignore.self>
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ $groupId ? 'Edit Training Group' : 'Add Training Group' }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form wire:submit="save">
        <div class="modal-body">
          <div class="mb-3">
            <label for="group-name" class="form-label">Name</label>
            <input type="text" id="group-name" class="form-control" wire:model="form.name" maxlength="100"
                   placeholder="e.g. Morning Bootcamp">
            @error('form.name') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="mb-3">
            <label for="group-description" class="form-label">Description (optional)</label>
            <textarea id="group-description" class="form-control" rows="2" wire:model="form.description" maxlength="1000"></textarea>
            @error('form.description') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="mb-2">
            <label for="group-capacity" class="form-label">Capacity (optional)</label>
            <input type="number" min="1" max="{{ App\Livewire\Forms\TrainingGroupForm::CAPACITY_MAX }}" id="group-capacity"
                   class="form-control" wire:model="form.capacity" placeholder="No limit">
            @error('form.capacity') <span class="text-danger">{{ $message }}</span> @enderror
            <small class="text-muted">Maximum number of members at one time. Leave blank for no limit.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
