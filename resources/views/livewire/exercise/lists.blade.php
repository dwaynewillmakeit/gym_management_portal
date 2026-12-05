<div x-data="{ tab: '{{ $types[0]->value ?? '' }}' }">
  {{-- Header card: back link, title, the one rule staff need; list tabs on phones (Stitch part 8). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex align-items-start gap-3">
        <a href="{{ route('exercises.all') }}" class="btn btn-icon btn-sm btn-outline-secondary flex-shrink-0" title="Exercise catalogue" aria-label="Back to the exercise catalogue">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div>
          <h4 class="mb-1">Exercise Lists</h4>
          <span class="text-muted">Entries are never deleted. Deactivate one to stop it being chosen; exercises that use it keep it.</span>
        </div>
      </div>
      <ul class="nav nav-pills flex-nowrap overflow-auto border-top pt-3 mt-3 d-xl-none" aria-label="Exercise lists">
        @foreach($types as $type)
          <li class="nav-item">
            <button type="button" class="nav-link text-nowrap px-2 px-sm-3" wire:ignore.self
                    :class="{ active: tab === '{{ $type->value }}' }" x-on:click="tab = '{{ $type->value }}'">
              {{ $type->pluralLabel() }} ({{ count($items[$type->value] ?? []) }})
            </button>
          </li>
        @endforeach
      </ul>
    </div>
  </div>

  <div class="row">
    @foreach($types as $type)
      <div class="col-xl-4" wire:ignore.self :class="{ 'd-none d-xl-block': tab !== '{{ $type->value }}' }">
        <div class="card mb-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $type->pluralLabel() }}</h5>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#listItemModal"
                    wire:click="openAddEditModal(null, '{{ $type->value }}')">
              <span class="tf-icons bx bx-plus"></span> Add
            </button>
          </div>
          {{-- Phones: one line per entry, actions underneath. --}}
          <ul class="list-group list-group-flush d-md-none">
            @forelse($items[$type->value] ?? [] as $item)
              @php $used = $usage[$type->value][$item->id] ?? 0; @endphp
              <li class="list-group-item" wire:key="list-item-card-{{ $item->id }}">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <span>
                    {{ $item->name }}
                    @unless($item->is_active)<span class="badge bg-label-secondary ms-1">Inactive</span>@endunless
                  </span>
                  <small class="text-muted text-nowrap">{{ $used }} {{ $used === 1 ? 'exercise' : 'exercises' }}</small>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-2">@include('livewire.exercise.partials.list-item-actions')</div>
              </li>
            @empty
              <li class="list-group-item text-center text-muted py-3">No entries yet.</li>
            @endforelse
          </ul>
          <div class="table-responsive text-nowrap d-none d-md-block">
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
                  <td>
                    {{ $usage[$type->value][$item->id] ?? 0 }}<span class="text-muted d-xl-none"> {{ ($usage[$type->value][$item->id] ?? 0) === 1 ? 'exercise' : 'exercises' }}</span>
                  </td>
                  <td class="text-end">@include('livewire.exercise.partials.list-item-actions')</td>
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
