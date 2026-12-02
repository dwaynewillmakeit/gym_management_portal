@php use App\Enums\FinanceType; @endphp
<div>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Finance Categories</h5>
      <div class="d-flex flex-wrap gap-2">
        <select class="form-select form-select-sm w-auto" wire:model.live="typeFilter" aria-label="Filter by type">
          <option value="">Income and expense</option>
          <option value="income">Income only</option>
          <option value="expense">Expense only</option>
        </select>
        @can('create', App\Models\FinanceCategory::class)
          <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                  data-bs-target="#addEditCategoryModal" wire:click="openAddEditModal(null, '{{ $typeFilter }}')">
            <span class="tf-icons bx bx-plus"></span> Add Category
          </button>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <p class="text-muted small mb-3">
        Categories are never deleted. Deactivate one to stop it being chosen for new entries; existing entries keep it.
      </p>
      @forelse($groups as $typeValue => $categories)
        @php $groupType = FinanceType::from($typeValue); @endphp
        <h6 class="mt-2">
          <span class="badge {{ $groupType->badgeClass() }}">{{ $groupType->label() }}</span>
        </h6>
        <div class="table-responsive text-nowrap mb-4">
          <table class="table table-hover table-sm">
            <thead>
            <tr>
              <th>Name</th>
              <th>Entries</th>
              <th>Status</th>
              <th>Action Buttons</th>
            </tr>
            </thead>
            <tbody class="table-border-bottom-0">
            @foreach($categories as $category)
              <tr wire:key="category-{{ $category->id }}">
                <td>{{ $category->name }}</td>
                <td>{{ $category->transactions_count }}</td>
                <td>
                  @if($category->is_active)
                    <span class="badge bg-label-success">Active</span>
                  @else
                    <span class="badge bg-label-secondary">Inactive</span>
                  @endif
                </td>
                <td>
                  @can('update', $category)
                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                            data-bs-target="#addEditCategoryModal" wire:click="openAddEditModal({{ $category->id }})">
                      Edit
                    </button>
                    @if($category->is_active)
                      <button type="button" class="btn btn-sm btn-outline-secondary"
                              wire:click="setActive({{ $category->id }}, false)"
                              wire:confirm="Deactivate {{ $category->name }}? Existing entries keep it, but it can no longer be chosen.">
                        Deactivate
                      </button>
                    @else
                      <button type="button" class="btn btn-sm btn-outline-success"
                              wire:click="setActive({{ $category->id }}, true)">
                        Activate
                      </button>
                    @endif
                  @endcan
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @empty
        <p class="text-center text-muted py-4 mb-0">No categories yet.</p>
      @endforelse
    </div>
  </div>

  {{-- Add / Edit Category Modal --}}
  <div class="modal fade" id="addEditCategoryModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">{{ $categoryId ? 'Edit Category' : 'Add Category' }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form wire:submit="save">
          <div class="modal-body">
            <div class="mb-3">
              <label for="category-type" class="form-label">Type</label>
              <select id="category-type" class="form-select" wire:model="form.type" @disabled($typeLocked)>
                <option value="expense">Expense</option>
                <option value="income">Income</option>
              </select>
              @if($typeLocked)
                <small class="text-muted">This category has entries, so its type cannot change.</small>
              @endif
              @error('form.type') <span class="text-danger d-block">{{ $message }}</span> @enderror
            </div>
            <div class="mb-3">
              <label for="category-name" class="form-label">Name</label>
              <input type="text" id="category-name" class="form-control" wire:model="form.name" maxlength="100">
              @error('form.name') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="category-active" wire:model="form.is_active">
              <label class="form-check-label" for="category-active">Active (can be chosen for new entries)</label>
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
</div>
