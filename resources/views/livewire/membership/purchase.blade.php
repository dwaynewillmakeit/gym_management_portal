@php use App\Support\Money; @endphp
<div>
  {{-- Page title with a back link (Stitch part 7): renewals go back to the client, purchases to the membership list. --}}
  @php
    $backUrl = $renewal && $client
      ? route('clients.show', ['client' => $client->id])
      : (auth()->user()->can('viewAny', \App\Models\Membership::class) ? route('memberships.all') : route('dashboard'));
  @endphp
  <div class="d-flex align-items-center gap-3 mb-4">
    <a href="{{ $backUrl }}" class="btn btn-icon btn-sm btn-outline-secondary" title="Back" aria-label="Back">
      <span class="tf-icons bx bx-arrow-back"></span>
    </a>
    <h4 class="mb-0">{{ $renewal ? 'Renew Membership' : 'Sell Membership' }}</h4>
  </div>

  <form wire:submit="save">
    <div class="row">
      <div class="col-lg-8">

        {{-- Client --}}
        <div class="card mb-4">
          <h5 class="card-header">Client</h5>
          <div class="card-body">
            @if($client)
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                  <h6 class="mb-1">{{ $client->name }}</h6>
                  <small class="text-muted d-block">{{ $client->telephone }}@if($client->email) · {{ $client->email }}@endif</small>
                  <span class="badge {{ $clientStatus->badgeClass() }} mt-2">{{ $clientStatus->label() }}</span>
                  @if($currentMembership)
                    <small class="text-muted ms-1">
                      {{ $currentMembership->plan_name }}: {{ $currentMembership->start_date->format('M d, Y') }} to {{ $currentMembership->end_date->format('M d, Y') }}
                    </small>
                  @endif
                </div>
                <div>
                  <a href="{{ route('clients.show', ['client' => $client->id]) }}" class="btn btn-sm btn-outline-primary">View profile</a>
                  @unless($renewal)
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearClient">Change client</button>
                  @endunless
                </div>
              </div>

              @unless($client->isActive())
                <div class="alert alert-warning mt-3 mb-0">
                  This client is inactive. Reactivate them on their profile before selling a membership.
                </div>
              @endunless

              @if($renewal && $previous)
                <hr>
                <small class="text-muted d-sm-none">
                  Previous: {{ $previous->plan_name }} · {{ $previous->start_date->format('M d') }} – {{ $previous->end_date->format('M d, Y') }} · {{ Money::format($previous->agreed_price) }}
                  <span class="badge {{ $previous->status()->badgeClass() }} ms-1">{{ $previous->status()->label() }}</span>
                </small>
                <div class="row d-none d-sm-flex">
                  <div class="col-sm-6 col-md-3 mb-2">
                    <small class="text-muted d-block">Previous plan</small>
                    <span>{{ $previous->plan_name }}</span>
                  </div>
                  <div class="col-sm-6 col-md-4 mb-2">
                    <small class="text-muted d-block">Previous period</small>
                    <span>{{ $previous->start_date->format('M d, Y') }} to {{ $previous->end_date->format('M d, Y') }}</span>
                  </div>
                  <div class="col-sm-6 col-md-2 mb-2">
                    <small class="text-muted d-block">Previous price</small>
                    <span>{{ Money::format($previous->agreed_price) }}</span>
                  </div>
                  <div class="col-sm-6 col-md-3 mb-2">
                    <small class="text-muted d-block">Status</small>
                    <span class="badge {{ $previous->status()->badgeClass() }}">{{ $previous->status()->label() }}</span>
                  </div>
                </div>
              @endif

              @if($upcomingMemberships->isNotEmpty())
                <div class="alert alert-info mt-3 mb-0">
                  Already booked:
                  @foreach($upcomingMemberships as $upcoming)
                    {{ $upcoming->plan_name }} from {{ $upcoming->start_date->format('M d, Y') }} to {{ $upcoming->end_date->format('M d, Y') }}@if(! $loop->last); @endif
                  @endforeach
                </div>
              @endif
            @else
              <label for="client-search" class="form-label">Search for a client</label>
              <div class="input-group input-group-merge">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="text" id="client-search" class="form-control" placeholder="Name, email or phone"
                       wire:model.live.debounce.400ms="clientSearch" autocomplete="off">
              </div>
              <div wire:loading wire:target="clientSearch" class="small text-muted mt-1">Searching...</div>
              @if($searchResults->isNotEmpty())
                <div class="list-group mt-2">
                  @foreach($searchResults as $result)
                    <button type="button" class="list-group-item list-group-item-action" wire:key="client-result-{{ $result->id }}"
                            wire:click="selectClient({{ $result->id }})">
                      <span class="fw-semibold">{{ $result->name }}</span>
                      <small class="text-muted ms-2">{{ $result->telephone }} {{ $result->email }}</small>
                    </button>
                  @endforeach
                </div>
              @elseif(mb_strlen(trim($clientSearch)) >= 2)
                <p class="text-muted mt-2 mb-0">No clients found.</p>
              @endif
              @if($canAddClients)
                <p class="mt-3 mb-0"><small>New client? <a href="{{ route('clients.create') }}">Register the client first</a>.</small></p>
              @endif
              @error('form.client') <span class="text-danger">{{ $message }}</span> @enderror
            @endif
          </div>
        </div>

        {{-- Membership --}}
        <div class="card mb-4">
          <h5 class="card-header">Membership</h5>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="plan" class="form-label">Membership plan</label>
                <select id="plan" class="form-select" wire:model.live="form.plan_id">
                  <option value="">Select a plan</option>
                  @foreach($plans as $p)
                    <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->durationLabel() }}, {{ Money::format($p->price) }})</option>
                  @endforeach
                </select>
                @if($plans->isEmpty())
                  <small class="text-muted">No active plans. Add one under Memberships → Membership Plans.</small>
                @endif
                @error('form.plan_id') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-3 col-6 mb-3">
                <small class="text-muted d-block">Duration</small>
                <span>{{ $plan?->durationLabel() ?? '—' }}</span>
              </div>
              <div class="col-md-3 col-6 mb-3">
                <small class="text-muted d-block">Standard price</small>
                <span>{{ $plan ? Money::format($plan->price) : '—' }}</span>
              </div>

              <div class="col-md-6 mb-3">
                <label for="start-date" class="form-label">Start date</label>
                <input type="date" id="start-date" class="form-control" wire:model.live="form.start_date"
                       @unless($canBackdate) min="{{ $today }}" @endunless>
                @if($renewal)
                  <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="useStartDate('today')">Today</button>
                    @if($dayAfterCurrent)
                      <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="useStartDate('after')">
                        Day after current ends ({{ \Carbon\Carbon::parse($dayAfterCurrent)->format('M d') }})
                      </button>
                    @endif
                  </div>
                @endif
                @error('form.start_date') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="end-date" class="form-label">End date (last day)</label>
                <input type="date" id="end-date" class="form-control" wire:model.live="form.end_date">
                @if($suggestedEnd && $form->end_date !== $suggestedEnd)
                  <small class="text-warning d-block">Adjusted from the plan period (suggested {{ \Carbon\Carbon::parse($suggestedEnd)->format('M d, Y') }}).</small>
                @else
                  <small class="text-muted d-block">Calculated from the plan. You can adjust it if needed.</small>
                @endif
                @error('form.end_date') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>

              @if($overlap)
                <div class="col-12">
                  <div class="alert alert-warning mb-0">
                    This period overlaps the client's {{ $overlap->plan_name }} membership
                    ({{ $overlap->start_date->format('M d, Y') }} to {{ $overlap->end_date->format('M d, Y') }}).
                    Choose a start date after {{ $overlap->end_date->format('M d, Y') }}.
                  </div>
                </div>
              @endif
            </div>
          </div>
        </div>

        {{-- Payment --}}
        <div class="card mb-4">
          <h5 class="card-header">Payment (paid in full)</h5>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="agreed-price" class="form-label">Agreed price (JMD)</label>
                <input type="text" inputmode="decimal" id="agreed-price" class="form-control" wire:model.live.debounce.500ms="form.agreed_price"
                       @unless($canOverride) readonly @endunless>
                @unless($canOverride)<small class="text-muted">Plan price. You can't change it.</small>@endunless
                @error('form.agreed_price') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>
              @if($canOverride && $plan && $form->agreed_price !== '' && $form->agreed_price !== (string) $plan->price)
                <div class="col-md-6 mb-3">
                  <label for="override-reason" class="form-label">Reason for price change</label>
                  <input type="text" id="override-reason" class="form-control" wire:model="form.override_reason">
                  @error('form.override_reason') <span class="text-danger d-block">{{ $message }}</span> @enderror
                </div>
              @endif
              <div class="col-md-6 mb-3">
                <label for="amount-received" class="form-label">Full amount received (JMD)</label>
                <input type="text" inputmode="decimal" id="amount-received" class="form-control" wire:model="form.amount_received" placeholder="0.00">
                @error('form.amount_received') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="date-paid" class="form-label">Payment date</label>
                <input type="date" id="date-paid" class="form-control" wire:model="form.date_paid" max="{{ $today }}">
                @error('form.date_paid') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="method" class="form-label">Payment method</label>
                <select id="method" class="form-select" wire:model="form.method">
                  @foreach(config('gym.payment_methods') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                  @endforeach
                </select>
                @error('form.method') <span class="text-danger d-block">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="reference" class="form-label">Transaction reference (optional)</label>
                <input type="text" id="reference" class="form-control" wire:model="form.reference" maxlength="100">
              </div>
              <div class="col-12 mb-3">
                <label for="notes" class="form-label">Notes (optional)</label>
                <textarea id="notes" class="form-control" rows="2" wire:model="form.notes" maxlength="1000"></textarea>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Summary --}}
      <div class="col-lg-4">
        <div class="card mb-4">
          <h5 class="card-header">Summary</h5>
          <div class="card-body">
            <small class="text-muted d-block">Client</small>
            <p class="mb-2">{{ $client?->name ?? '—' }}</p>
            <small class="text-muted d-block">Plan</small>
            <p class="mb-2">{{ $plan?->name ?? '—' }}</p>
            <small class="text-muted d-block">Period</small>
            <p class="mb-2">
              @if(\App\Support\BusinessDate::isValid($form->start_date) && \App\Support\BusinessDate::isValid($form->end_date))
                {{ \Carbon\Carbon::parse($form->start_date)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($form->end_date)->format('M d, Y') }}
              @else
                —
              @endif
            </p>
            <small class="text-muted d-block">Agreed price</small>
            <p class="mb-2">{{ Money::isValid($form->agreed_price) ? Money::format($form->agreed_price) : '—' }}</p>
            <small class="text-muted d-block">Amount received</small>
            <p class="mb-3">{{ Money::isValid($form->amount_received) ? Money::format($form->amount_received) : '—' }}</p>

            <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled" wire:target="save"
                    @disabled(! $client || ! $plan || ! $client->isActive())>
              <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
              Confirm Membership &amp; Payment
            </button>
            <small class="text-muted d-block mt-2">The receipt PDF is on the membership page after you confirm.</small>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
