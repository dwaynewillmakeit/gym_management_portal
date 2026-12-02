{{-- Plan name, dates and notes. Expects $model (form property) and $prefix (id prefix). --}}
<div class="mb-3">
  <label for="{{ $prefix }}-name" class="form-label">Name</label>
  <input type="text" id="{{ $prefix }}-name" class="form-control" wire:model="{{ $model }}.name" maxlength="150"
         placeholder="e.g. 8-week strength block">
  @error($model.'.name') <span class="text-danger">{{ $message }}</span> @enderror
</div>
<div class="row">
  <div class="col-md-6 mb-3">
    <label for="{{ $prefix }}-starts-on" class="form-label">Start date</label>
    <input type="date" id="{{ $prefix }}-starts-on" class="form-control" wire:model="{{ $model }}.starts_on">
    @error($model.'.starts_on') <span class="text-danger">{{ $message }}</span> @enderror
  </div>
  <div class="col-md-6 mb-3">
    <label for="{{ $prefix }}-ends-on" class="form-label">End date (optional)</label>
    <input type="date" id="{{ $prefix }}-ends-on" class="form-control" wire:model="{{ $model }}.ends_on">
    @error($model.'.ends_on') <span class="text-danger">{{ $message }}</span> @enderror
  </div>
</div>
<div class="mb-2">
  <label for="{{ $prefix }}-notes" class="form-label">Notes (optional)</label>
  <textarea id="{{ $prefix }}-notes" class="form-control" rows="3" wire:model="{{ $model }}.notes"
            maxlength="{{ App\Models\TrainingPlan::NOTES_MAX }}" placeholder="Goal, focus, progression"></textarea>
  @error($model.'.notes') <span class="text-danger">{{ $message }}</span> @enderror
</div>
