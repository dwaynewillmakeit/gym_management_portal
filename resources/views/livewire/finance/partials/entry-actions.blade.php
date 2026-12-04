{{-- Edit / Delete for one other income or expense entry. Expects $entry and $type. --}}
@can('update', $entry)
  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
          data-bs-target="#addEditEntryModal" wire:click="openAddEditModal({{ $entry->id }})">
    Edit
  </button>
@endcan
@can('delete', $entry)
  <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $entry->id }})"
          wire:confirm="Delete this {{ strtolower($type->label()) }} entry of {{ \App\Support\Money::format($entry->amount) }}?">
    Delete
  </button>
@endcan
