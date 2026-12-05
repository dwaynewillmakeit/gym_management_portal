{{-- Exercise list entry actions (rename, deactivate / activate), shared by the table and the phone list. Expects $item. --}}
<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#listItemModal"
        wire:click="openAddEditModal({{ $item->id }})">Rename</button>
@if($item->is_active)
  <button type="button" class="btn btn-sm btn-outline-danger" wire:click="setActive({{ $item->id }}, false)"
          wire:confirm="Deactivate {{ $item->name }}? Exercises that use it keep it, but it can no longer be chosen.">Deactivate</button>
@else
  <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive({{ $item->id }}, true)">Activate</button>
@endif
