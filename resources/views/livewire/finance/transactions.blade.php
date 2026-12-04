@php
  use App\Support\Money;
  $isIncome = $type === \App\Enums\FinanceType::Income;
@endphp
<div>
  {{-- Page header: title, buttons and the finance section pills (Stitch part 4). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">{{ $isIncome ? 'Other Income' : 'Expenses' }}</h4>
          <span class="text-muted d-none d-sm-inline">
            {{ $isIncome
              ? 'Income other than membership payments. Membership payments are recorded when a membership is purchased or renewed, and are included in the financial summary automatically.'
              : 'Track gym operating costs, vendor payments and categories.' }}
          </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if($canManageCategories)
            <a href="{{ route('finance.categories') }}" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block">
              <span class="tf-icons bx bx-category me-1"></span>Categories
            </a>
          @endif
          @if($canCreate)
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#addEditEntryModal" wire:click="openAddEditModal">
              <span class="tf-icons bx bx-plus"></span>
              {{ $isIncome ? 'Add Income' : 'Add Expense' }}
            </button>
          @endif
        </div>
      </div>
      @if($isIncome)
        <small class="text-muted d-sm-none d-block mt-2">Membership payments are not listed here; they are recorded with each membership.</small>
      @endif
      @include('livewire.finance.partials.section-pills', ['active' => $isIncome ? 'income' : 'expenses'])
    </div>
  </div>

  <div class="card">
    <div class="card-body">
      {{-- Phones: filters fold away behind a button that shows the date range (Stitch part 4). --}}
      <button type="button" class="btn btn-sm btn-outline-secondary w-100 d-flex justify-content-between align-items-center d-md-none mb-2"
              data-bs-toggle="collapse" data-bs-target="#entry-filters" aria-expanded="false" aria-controls="entry-filters">
        <span><span class="bx bx-filter-alt me-1"></span>Filters{{ $filtered ? ' (on)' : '' }}</span>
        <span class="text-muted">
          {{ \App\Support\BusinessDate::isValid($from) ? \Carbon\CarbonImmutable::parse($from)->format('M d') : '…' }} –
          {{ \App\Support\BusinessDate::isValid($to) ? \Carbon\CarbonImmutable::parse($to)->format('M d, Y') : '…' }}
        </span>
      </button>
      <div class="row g-2 mb-2 collapse d-md-flex" id="entry-filters" wire:ignore.self>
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
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-search"></i></span>
            <input type="text" id="filter-search" class="form-control" placeholder="Description, {{ strtolower($type->partyLabel()) }}, reference"
                   wire:model.live.debounce.500ms="search">
          </div>
        </div>
      </div>
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <button type="button" class="btn btn-sm btn-link px-0" wire:click="clearFilters">Reset to this month</button>
        <div class="bg-lighter rounded px-3 py-1">
          Total for these filters:
          <strong class="{{ $isIncome ? 'text-success' : 'text-danger' }}">{{ Money::formatCents($totalCents) }}</strong>
          <span wire:loading class="spinner-border spinner-border-sm ms-1 text-muted" role="status"></span>
        </div>
      </div>
      @if($rangeError)
        <div class="alert alert-warning py-2">{{ $rangeError }}</div>
      @endif
      @php $emptyText = $filtered ? 'No entries match your filters.' : 'No entries in this period.'; @endphp

      {{-- Desktop / tablet: table with paired columns (Stitch part 4). --}}
      <div class="table-responsive text-nowrap d-none d-md-block">
        <table class="table table-hover">
          <thead>
          <tr>
            <th>Date</th>
            <th>{{ $isIncome ? 'Income' : 'Expense' }} &amp; {{ $type->partyLabel() }}</th>
            <th>Category</th>
            <th>Method &amp; recorded by</th>
            <th class="text-end">Amount (JMD)</th>
            <th class="text-end">Actions</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($entries as $entry)
            <tr wire:key="entry-{{ $entry->id }}">
              <td>{{ $entry->occurred_on->format('M d, Y') }}</td>
              <td class="text-wrap">
                <span class="fw-semibold">{{ $entry->description }}</span>
                @if($entry->party)
                  <small class="text-muted d-block">{{ $entry->party }}</small>
                @endif
                @if($entry->reference)
                  <small class="text-muted d-block">Ref: {{ $entry->reference }}</small>
                @endif
                @if($entry->notes)
                  <small class="text-muted d-block">{{ $entry->notes }}</small>
                @endif
              </td>
              <td>
                <span class="badge {{ $entry->category->is_active ? 'bg-label-primary' : 'bg-label-secondary' }}">{{ $entry->category->name }}</span>
                @unless($entry->category->is_active)
                  <small class="text-muted d-block">Inactive</small>
                @endunless
              </td>
              <td>
                {{ $entry->methodLabel() ?? '—' }}
                <small class="text-muted d-block">{{ $entry->creator?->name ?? '—' }}</small>
              </td>
              <td class="text-end fw-semibold">{{ Money::format($entry->amount) }}</td>
              <td class="text-end">
                @include('livewire.finance.partials.entry-actions')
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">{{ $emptyText }}</td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>

      {{-- Phones: one card per entry with the same data and actions. --}}
      <ul class="list-group d-md-none">
        @forelse($entries as $entry)
          <li class="list-group-item" wire:key="entry-card-{{ $entry->id }}">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
              <span class="badge {{ $entry->category->is_active ? 'bg-label-primary' : 'bg-label-secondary' }}">{{ $entry->category->name }}{{ $entry->category->is_active ? '' : ' (inactive)' }}</span>
              <small class="text-muted">{{ $entry->occurred_on->format('M d, Y') }}</small>
            </div>
            <div class="d-flex justify-content-between gap-2">
              <div>
                <span class="fw-semibold d-block">{{ $entry->description }}</span>
                @if($entry->party)
                  <small class="text-muted d-block">{{ $entry->party }}</small>
                @endif
              </div>
              <span class="fw-semibold text-nowrap">{{ Money::format($entry->amount) }}</span>
            </div>
            <small class="text-muted d-block">{{ $entry->methodLabel() ?? '—' }} · {{ $entry->creator?->name ?? '—' }}</small>
            @if($entry->reference)
              <small class="text-muted d-block">Ref: {{ $entry->reference }}</small>
            @endif
            <div class="d-flex gap-2 mt-2">
              @include('livewire.finance.partials.entry-actions')
            </div>
          </li>
        @empty
          <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
        @endforelse
      </ul>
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
