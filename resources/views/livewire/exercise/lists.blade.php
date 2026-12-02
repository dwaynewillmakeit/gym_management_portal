<div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-muted small mb-0">Entries are never deleted. Deactivate one to stop it being chosen; exercises that use it keep it.</p>
    <a href="{{ route('exercises.all') }}" class="btn btn-sm btn-outline-secondary">Exercise catalogue</a>
  </div>

  <div class="row">
    @foreach($types as $type)
      <div class="col-lg-4">
        <div class="card mb-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $type->pluralLabel() }}</h5>
            <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#listItemModal"
                    wire:click="openAddEditModal(null, '{{ $type->value }}')">
              <span class="tf-icons bx bx-plus"></span> Add
            </button>
          </div>
          <div class="table-responsive text-nowrap">
            <table class="table table-hover table-sm">
              <thead>
              <tr>
                <th>Name</th>
                <th>Used</th>
                <th></th>
              </tr>
              </thead>
              <tbody class="table-border-bottom-0">
              @forelse($items[$type->value] ?? [] as $item)
                <tr wire:key="list-item-{{ $item->id }}">
                  <td>
                    {{ $item->name }}
                    @unless($item->is_active)<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
                  </td>
                  <td>{{ $usage[$type->value][$item->id] ?? 0 }}</td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-text-secondary p-0 me-2" data-bs-toggle="modal" data-bs-target="#listItemModal"
                            wire:click="openAddEditModal({{ $item->id }})">Rename</button>
                    @if($item->is_active)
                      <button type="button" class="btn btn-sm btn-text-secondary p-0" wire:click="setActive({{ $item->id }}, false)"
                              wire:confirm="Deactivate {{ $item->name }}? Exercises that use it keep it, but it can no longer be chosen.">Deactivate</button>
                    @else
                      <button type="button" class="btn btn-sm btn-text-success p-0" wire:click="setActive({{ $item->id }}, true)">Activate</button>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center text-muted py-3">No entries yet.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- Add / Rename Modal --}}
  <div class="modal fade" id="listItemModal" tabindex="-1" style="display: none;" aria-modal="true" role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">{{ $itemId ? 'Rename' : 'Add' }} {{ strtolower($modalType->label()) }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form wire:submit="save">
          <div class="modal-body">
            <label for="list-item-name" class="form-label">Name</label>
            <input type="text" id="list-item-name" class="form-control" wire:model="name" maxlength="100">
            @error('name') <span class="text-danger">{{ $message }}</span> @enderror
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
</div>
