@php use App\Support\Money; @endphp
<div>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">{{ $type === \App\Enums\FinanceType::Income ? 'Other Income' : 'Expenses' }}</h5>
      <div class="d-flex flex-wrap gap-2">
        @if($canManageCategories)
          <a href="{{ route('finance.categories') }}" class="btn btn-sm btn-outline-secondary">Categories</a>
        @endif
        @if($canCreate)
          <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                  data-bs-target="#addEditEntryModal" wire:click="openAddEditModal">
            <span class="tf-icons bx bx-plus"></span>
            {{ $type === \App\Enums\FinanceType::Income ? 'Add Income' : 'Add Expense' }}
          </button>
        @endif
      </div>
    </div>
    <div class="card-body">
      @if($type === \App\Enums\FinanceType::Income)
        <p class="text-muted small">
          Income other than membership payments. Membership payments are recorded when a membership is
          purchased or renewed, and are included in the financial summary automatically.
        </p>
      @endif

      <div class="row g-2 mb-2">
        <div class="col-6 col-md-2">
          <label for="filter-from" class="form-label">From</label>
          <input type="date" id="filter-from" class="form-control" wire:model.live="from">
        </div>
        <div class="col-6 col-md-2">
          <label for="filter-to" class="form-label">To</label>
          <input type="date" id="filter-to" class="form-control" wire:model.live="to">
        </div>
        <div class="col-md-3">
          <label for="filter-category" class="form-label">Category</label>
          <select id="filter-category" class="form-select" wire:model.live="categoryFilter">
            <option value="">All categories</option>
            @foreach($categories as $category)
              <option value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label for="filter-method" class="form-label">Method</label>
          <select id="filter-method" class="form-select" wire:model.live="methodFilter">
            <option value="">All methods</option>
            @foreach($filterMethods as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label for="filter-search" class="form-label">Search</label>
          <input type="text" id="filter-search" class="form-control" placeholder="Description, {{ strtolower($type->partyLabel()) }}, reference"
                 wire:model.live.debounce.500ms="search">
        </div>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <button type="button" class="btn btn-sm btn-link px-0" wire:click="clearFilters">Reset to this month</button>
        <div>
          Total for these filters:
          <strong class="{{ $type === \App\Enums\FinanceType::Income ? 'text-success' : 'text-danger' }}">{{ Money::formatCents($totalCents) }}</strong>
          <span wire:loading class="spinner-border spinner-border-sm ms-1 text-muted" role="status"></span>
        </div>
      </div>
      @if($rangeError)
        <div class="alert alert-warning py-2">{{ $rangeError }}</div>
      @endif

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Date</th>
            <th>Category</th>
            <th>Description</th>
            <th>{{ $type->partyLabel() }}</th>
            <th>Method</th>
            <th class="text-end">Amount (JMD)</th>
            <th>Recorded by</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($entries as $entry)
            <tr wire:key="entry-{{ $entry->id }}">
              <td>{{ $entry->occurred_on->format('M d, Y') }}</td>
              <td>
                {{ $entry->category->name }}
                @unless($entry->category->is_active)
                  <span class="badge bg-label-secondary">Inactive</span>
                @endunless
              </td>
              <td class="text-wrap">
                {{ $entry->description }}
                @if($entry->reference)
                  <small class="text-muted d-block">Ref: {{ $entry->reference }}</small>
                @endif
                @if($entry->notes)
                  <small class="text-muted d-block">{{ $entry->notes }}</small>
                @endif
              </td>
              <td>{{ $entry->party ?? '—' }}</td>
              <td>{{ $entry->methodLabel() ?? '—' }}</td>
              <td class="text-end">{{ Money::format($entry->amount) }}</td>
              <td>{{ $entry->creator?->name ?? '—' }}</td>
              <td>
                @can('update', $entry)
                  <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                          data-bs-target="#addEditEntryModal" wire:click="openAddEditModal({{ $entry->id }})">
                    Edit
                  </button>
                @endcan
                @can('delete', $entry)
                  <button type="button" class="btn btn-sm btn-danger" wire:click="delete({{ $entry->id }})"
                          wire:confirm="Delete this {{ strtolower($type->label()) }} entry of {{ Money::format($entry->amount) }}?">
                    Delete
                  </button>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted py-4">
                {{ $filtered ? 'No entries match your filters.' : 'No entries in this period.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $entries->links() }}
  </div>

  {{-- Add / Edit Entry Modal --}}
  <div class="modal fade" id="addEditEntryModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            {{ $transactionId ? 'Edit' : 'Add' }} {{ $type === \App\Enums\FinanceType::Income ? 'Income' : 'Expense' }}
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form wire:submit="save">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="entry-category" class="form-label">Category</label>
                <select id="entry-category" class="form-select" wire:model="form.finance_category_id">
                  <option value="">Choose a category</option>
                  @foreach($categories as $category)
                    @if($category->is_active || (string) $category->id === $form->finance_category_id)
                      <option value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
                    @endif
                  @endforeach
                </select>
                @error('form.finance_category_id') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-3 mb-3">
                <label for="entry-date" class="form-label">Date</label>
                <input type="date" id="entry-date" class="form-control" wire:model="form.occurred_on"
                       max="{{ \App\Support\BusinessDate::today()->format('Y-m-d') }}">
                @error('form.occurred_on') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-3 mb-3">
                <label for="entry-amount" class="form-label">Amount (JMD)</label>
                <input type="text" inputmode="decimal" id="entry-amount" class="form-control" wire:model="form.amount" placeholder="0.00">
                @error('form.amount') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-12 mb-3">
                <label for="entry-description" class="form-label">Description</label>
                <input type="text" id="entry-description" class="form-control" wire:model="form.description" maxlength="255"
                       placeholder="{{ $type === \App\Enums\FinanceType::Income ? 'e.g. Personal training session' : 'e.g. JPS electricity bill' }}">
                @error('form.description') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-5 mb-3">
                <label for="entry-party" class="form-label">{{ $type->partyLabel() }} (optional)</label>
                <input type="text" id="entry-party" class="form-control" wire:model="form.party" maxlength="150">
                @error('form.party') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-3 mb-3">
                <label for="entry-method" class="form-label">Method</label>
                <select id="entry-method" class="form-select" wire:model="form.method">
                  @foreach($methods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                  @endforeach
                </select>
                @error('form.method') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-4 mb-3">
                <label for="entry-reference" class="form-label">Reference (optional)</label>
                <input type="text" id="entry-reference" class="form-control" wire:model="form.reference" maxlength="100"
                       placeholder="Receipt or invoice no.">
                @error('form.reference') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-12 mb-1">
                <label for="entry-notes" class="form-label">Notes (optional)</label>
                <textarea id="entry-notes" class="form-control" rows="2" wire:model="form.notes" maxlength="2000"></textarea>
                @error('form.notes') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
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
