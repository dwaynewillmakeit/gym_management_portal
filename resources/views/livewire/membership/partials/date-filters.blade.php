{{-- Start / expiry date range filters for All Memberships. Expects $suffix (keeps ids unique between the phone and desktop copies) and $col. --}}
@foreach([['startFrom', 'Start from'], ['startTo', 'Start to'], ['endFrom', 'Expiry from'], ['endTo', 'Expiry to']] as [$field, $label])
  <div class="{{ $col }}">
    <label class="form-label small mb-0" for="{{ $field }}{{ $suffix }}">{{ $label }}</label>
    <input type="date" id="{{ $field }}{{ $suffix }}" class="form-control" wire:model.live="{{ $field }}">
  </div>
@endforeach
