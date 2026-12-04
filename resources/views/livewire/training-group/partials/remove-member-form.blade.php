{{-- Inline "remove member" form, shown in the table and in the phone list. Expects $today and $idSuffix (keeps element ids unique). --}}
<form wire:submit="removeMember" class="row g-2 align-items-end py-2">
  <div class="col-md-3">
    <label for="member-left-on{{ $idSuffix }}" class="form-label">Leave date</label>
    <input type="date" id="member-left-on{{ $idSuffix }}" class="form-control form-control-sm" wire:model="memberLeftOn" max="{{ $today }}">
  </div>
  <div class="col-md-5">
    <label for="member-left-reason{{ $idSuffix }}" class="form-label">Reason (optional)</label>
    <input type="text" id="member-left-reason{{ $idSuffix }}" class="form-control form-control-sm" wire:model="memberLeftReason"
           maxlength="{{ App\Models\TrainingGroupMember::REASON_MAX }}">
  </div>
  <div class="col-md-4 text-end">
    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="cancelRemovingMember">Cancel</button>
    <button type="submit" class="btn btn-sm btn-secondary" wire:loading.attr="disabled" wire:target="removeMember">Remove</button>
  </div>
  <div class="col-12 text-wrap">
    @error('memberLeftOn') <span class="text-danger d-block">{{ $message }}</span> @enderror
    @error('memberLeftReason') <span class="text-danger d-block">{{ $message }}</span> @enderror
  </div>
</form>
