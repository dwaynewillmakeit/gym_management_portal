{{--
  Set duration as two number boxes, minutes and seconds (C107), so phones show the number pad.
  Expects $model (the set path, e.g. "entries.0.sets.1") and $setLabel ("Set 2").
  Optional $target (seconds): shown as the placeholders, e.g. 1 : 30.
--}}
@php
  $target = isset($target) && $target !== null ? \App\Support\Duration::toInputs((int) $target) : null;
  $invalid = $errors->has("$model.duration_min") || $errors->has("$model.duration_sec");
@endphp
<div class="input-group input-group-sm flex-nowrap" style="min-width: 8.5rem">
  <input type="number" inputmode="numeric" min="0" max="{{ \App\Support\Duration::MINUTES_MAX }}" step="1"
         class="form-control @if($invalid) is-invalid @endif" wire:model="{{ $model }}.duration_min"
         placeholder="{{ $target['min'] ?? 'min' }}" aria-label="{{ $setLabel }} duration, minutes">
  <span class="input-group-text px-1">:</span>
  <input type="number" inputmode="numeric" min="0" max="59" step="1"
         class="form-control @if($invalid) is-invalid @endif" wire:model="{{ $model }}.duration_sec"
         placeholder="{{ $target ? str_pad($target['sec'], 2, '0', STR_PAD_LEFT) : 'sec' }}" aria-label="{{ $setLabel }} duration, seconds">
</div>
@error("$model.duration_min") <span class="text-danger small d-block">{{ $message }}</span> @enderror
@error("$model.duration_sec") <span class="text-danger small d-block">{{ $message }}</span> @enderror
