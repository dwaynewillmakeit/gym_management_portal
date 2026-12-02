{{-- Routine name + description modal. Expects $modalId, $title, $model (form property) and $submit (action). --}}
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" style="display: none;" aria-modal="true"
     role="dialog" wire:ignore.self>
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">{{ $title }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form wire:submit="{{ $submit }}">
        <div class="modal-body">
          <div class="mb-3">
            <label for="{{ $modalId }}-name" class="form-label">Name</label>
            <input type="text" id="{{ $modalId }}-name" class="form-control" wire:model="{{ $model }}.name" maxlength="150"
                   placeholder="e.g. Beginner full body A">
            @error($model.'.name') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="mb-2">
            <label for="{{ $modalId }}-description" class="form-label">Description (optional)</label>
            <textarea id="{{ $modalId }}-description" class="form-control" rows="3" wire:model="{{ $model }}.description"
                      maxlength="{{ App\Livewire\Forms\RoutineForm::DESCRIPTION_MAX }}"
                      placeholder="Goal, level, how often"></textarea>
            @error($model.'.description') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="{{ $submit }}">
            <span wire:loading wire:target="{{ $submit }}" class="spinner-border spinner-border-sm me-1"></span>
            Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
