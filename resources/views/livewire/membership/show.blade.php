@php use App\Support\Money; @endphp
<div>
  {{-- Header card: back link, number, status on phones, actions (Stitch part 7). --}}
  <div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <a href="{{ route('memberships.all') }}" class="btn btn-icon btn-sm btn-outline-secondary" title="All memberships" aria-label="Back to all memberships">
          <span class="tf-icons bx bx-arrow-back"></span>
        </a>
        <div>
          <h4 class="mb-0">Membership #{{ $membership->id }}</h4>
          <small class="d-none d-sm-inline"><a href="{{ route('memberships.all') }}" class="text-muted">All memberships</a></small>
          <span class="badge {{ $status->badgeClass() }} d-sm-none">{{ $status->label() }}</span>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        @if($canReceipt)
          <a href="{{ route('memberships.receipt', ['membership' => $membership->id]) }}" class="btn btn-sm btn-outline-secondary">
            <span class="tf-icons bx bxs-file-pdf me-1"></span>Receipt PDF
          </a>
        @endif
        @if($canEmailReceipt)
          @livewire('communication.compose', ['client' => $membership->client, 'type' => 'receipt', 'membership' => $membership, 'buttonClass' => 'btn btn-sm btn-outline-secondary'], key('compose-receipt-' . $membership->id))
        @endif
        @if($canRemind)
          @livewire('communication.compose', ['client' => $membership->client, 'type' => 'reminder', 'membership' => $membership, 'label' => 'Send reminder', 'buttonClass' => 'btn btn-sm btn-outline-warning'], key('compose-reminder-' . $membership->id))
        @endif
        @if($canRenew)
          <a href="{{ route('memberships.renew', ['client' => $membership->client_id]) }}" class="btn btn-sm btn-primary">
            <span class="tf-icons bx bx-refresh me-1"></span>Renew
          </a>
        @endif
        @if($canCancel)
          <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelMembershipModal">
            <span class="d-none d-sm-inline">Cancel membership</span><span class="d-sm-none">Cancel</span>
          </button>
        @endif
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="card mb-4">
        <div class="card-body">
          <div class="d-flex align-items-center gap-3 mb-3">
            <span class="avatar"><span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($membership->client->name) }}</span></span>
            <h5 class="card-title mb-0">{{ $membership->client->name }}</h5>
          </div>
          <small class="text-muted d-block mb-1">Telephone</small>
          <h6>{{ $membership->client->telephone }}</h6>
          <small class="text-muted d-block mb-1">Email</small>
          <h6 class="text-break">{{ $membership->client->email ?: '—' }}</h6>
          <a href="{{ route('clients.show', ['client' => $membership->client_id]) }}" class="btn btn-sm btn-outline-primary mt-2">Client profile</a>
        </div>
      </div>
    </div>

    <div class="col-md-8">
      <div class="card mb-4">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <h5 class="card-title mb-0">{{ $membership->plan_name }}</h5>
            <div>
              <span class="badge {{ $status->badgeClass() }}">{{ $status->label() }}</span>
              @if($membership->isExpiringSoon())
                <span class="badge bg-label-warning">Expiring soon</span>
              @endif
              @if($lastReminder)
                <small class="d-block text-muted text-end mt-1">
                  Reminder {{ $lastReminder->channel === 'whatsapp' ? 'opened in WhatsApp' : 'emailed' }} {{ $lastReminder->created_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y') }}
                </small>
              @endif
            </div>
          </div>
          <div class="row">
            <div class="col-sm-6 mb-3">
              <small class="text-muted d-block">Period</small>
              <h6 class="mb-0">{{ $membership->start_date->format('M d, Y') }} to {{ $membership->end_date->format('M d, Y') }}</h6>
              @if($membership->end_date_adjusted)<small class="text-warning">End date adjusted by staff</small>@endif
            </div>
            <div class="col-6 mb-3">
              <small class="text-muted d-block">Duration (at purchase)</small>
              <h6 class="mb-0">{{ \App\Models\MembershipPlan::describeDuration($membership->duration_unit, $membership->duration_value) }}</h6>
            </div>
            <div class="col-6 mb-3">
              <small class="text-muted d-block">Agreed price</small>
              <h6 class="mb-0">{{ Money::format($membership->agreed_price) }}</h6>
              @if($membership->standard_price !== null && $membership->standard_price !== $membership->agreed_price)
                <small class="text-muted">Plan price was {{ Money::format($membership->standard_price) }}. Reason: {{ $membership->price_override_reason }}</small>
              @endif
            </div>
            <div class="col-6 mb-3">
              <small class="text-muted d-block">Type</small>
              <h6 class="mb-0">{{ $membership->source === \App\Models\Membership::SOURCE_PURCHASE ? 'New membership' : ucfirst($membership->source) }}</h6>
              @if($membership->isLegacy())<small class="text-muted">Created from an older payment record; the original plan is unknown.</small>@endif
            </div>
            <div class="col-6 mb-3">
              <small class="text-muted d-block">Recorded by</small>
              <h6 class="mb-0">{{ $membership->creator?->name ?? '—' }}</h6>
              <small class="text-muted">{{ $membership->created_at?->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }}</small>
            </div>
            @if($membership->isCancelled())
              <div class="col-sm-6 mb-3">
                <small class="text-muted d-block">Cancelled</small>
                <h6 class="mb-0">{{ $membership->cancelled_at->copy()->setTimezone(config('gym.timezone'))->format('M d, Y g:i A') }} by {{ $membership->canceller?->name ?? '—' }}</h6>
                <small class="text-muted">Reason: {{ $membership->cancellation_reason }}</small>
              </div>
            @endif
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Payment</h5>
        <div class="card-body">
          @if(! $canViewPayment)
            <p class="text-muted mb-0">You don't have permission to view payment records.</p>
          @elseif($membership->payment)
            <div class="row">
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Date paid</small>{{ \Carbon\Carbon::parse($membership->payment->date_paid)->format('M d, Y') }}</div>
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Amount</small>{{ Money::format($membership->payment->amount) }}</div>
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Method</small>{{ $membership->payment->methodLabel() ?? '—' }}</div>
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Reference</small>{{ $membership->payment->reference ?: '—' }}</div>
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Recorded by</small>{{ $membership->payment->creator?->name ?? '—' }}</div>
              <div class="col-6 col-sm-4 mb-2"><small class="text-muted d-block">Payment #</small>{{ $membership->payment->id }}@if($membership->payment->trashed()) <span class="badge bg-label-secondary">Deleted</span>@endif</div>
              @if($membership->payment->notes)
                <div class="col-12"><small class="text-muted d-block">Notes</small>{{ $membership->payment->notes }}</div>
              @endif
            </div>
            @if($membership->refund)
              @php $refundRow = $membership->refund; @endphp
              <div class="alert alert-warning mt-3 mb-0">
                <strong>Refunded {{ Money::format($refundRow->amount) }}</strong>
                on {{ $refundRow->refunded_on->format('M d, Y') }}{{ $refundRow->methodLabel() ? ' by '.$refundRow->methodLabel() : '' }}{{ $refundRow->reference ? ' (ref. '.$refundRow->reference.')' : '' }}.
                Recorded by {{ $refundRow->creator?->name ?? '—' }}. Membership revenue is reduced on the refund date.
              </div>
            @endif
          @else
            <p class="text-muted mb-0">No payment is linked to this membership.</p>
          @endif
        </div>
      </div>

      <div class="card mb-4">
        <h5 class="card-header">Client membership history</h5>
        {{-- Phones: one row per membership --}}
        <ul class="list-group list-group-flush d-md-none">
          @foreach($history as $item)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2 {{ $item->id === $membership->id ? 'bg-lighter' : '' }}" wire:key="history-card-{{ $item->id }}">
              <span>
                <a href="{{ route('memberships.show', ['membership' => $item->id]) }}" class="fw-semibold">{{ $item->plan_name }}</a>
                <small class="text-muted d-block">{{ $item->start_date->format('M d') }} – {{ $item->end_date->format('M d, Y') }} · {{ Money::format($item->agreed_price) }}</small>
              </span>
              <span class="badge {{ $item->status()->badgeClass() }}">{{ $item->status()->label() }}</span>
            </li>
          @endforeach
        </ul>
        <div class="table-responsive text-nowrap d-none d-md-block">
          <table class="table table-sm">
            <thead><tr><th>Plan</th><th>Period</th><th>Price</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($history as $item)
              <tr wire:key="history-{{ $item->id }}" @class(['table-active' => $item->id === $membership->id])>
                <td><a href="{{ route('memberships.show', ['membership' => $item->id]) }}">{{ $item->plan_name }}</a></td>
                <td>{{ $item->start_date->format('M d, Y') }} to {{ $item->end_date->format('M d, Y') }}</td>
                <td>{{ Money::format($item->agreed_price) }}</td>
                <td><span class="badge {{ $item->status()->badgeClass() }}">{{ $item->status()->label() }}</span></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  @if($canCancel)
    <div class="modal fade" id="cancelMembershipModal" tabindex="-1" style="display: none;" aria-modal="true" role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Cancel membership</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="cancel">
            <div class="modal-body">
              <p class="mb-1"><strong>{{ $membership->client->name }}</strong>, {{ $membership->plan_name }}</p>
              <p class="mb-1">{{ $membership->start_date->format('M d, Y') }} to {{ $membership->end_date->format('M d, Y') }}
                <span class="badge {{ $status->badgeClass() }}">{{ $status->label() }}</span></p>
              <div class="alert alert-warning my-3">
                The membership stops counting as active immediately. Its payment record is kept
                @if($canRefund) and a refund is recorded only if you tick "Refund" below @else and <strong>no refund is made</strong>@endif.
                This cannot be undone.
              </div>
              <label for="cancellation-reason" class="form-label">Reason</label>
              <textarea id="cancellation-reason" class="form-control" rows="2" wire:model="cancellationReason" maxlength="500"></textarea>
              @error('cancellationReason') <span class="text-danger">{{ $message }}</span> @enderror

              @if($canRefund)
                <div class="form-check mt-3">
                  <input class="form-check-input" type="checkbox" id="refund" wire:model.live="refund">
                  <label class="form-check-label" for="refund">
                    Refund (paid {{ Money::format($membership->payment->amount) }} on {{ \Carbon\Carbon::parse($membership->payment->date_paid)->format('M d, Y') }})
                  </label>
                </div>
                @if($refund)
                  <div class="row mt-2">
                    <div class="col-sm-6 mb-2">
                      <label for="refund-amount" class="form-label">Amount refunded</label>
                      <input type="text" inputmode="decimal" id="refund-amount" class="form-control" wire:model="refundAmount">
                      @error('refundAmount') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-sm-6 mb-2">
                      <label for="refund-date" class="form-label">Refund date</label>
                      <input type="date" id="refund-date" class="form-control" wire:model="refundedOn" max="{{ $today }}">
                      @error('refundedOn') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-sm-6 mb-2">
                      <label for="refund-method" class="form-label">Method (optional)</label>
                      <select id="refund-method" class="form-select" wire:model="refundMethod">
                        <option value="">—</option>
                        @foreach($paymentMethods as $key => $label)
                          <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                      </select>
                      @error('refundMethod') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-sm-6 mb-2">
                      <label for="refund-reference" class="form-label">Reference (optional)</label>
                      <input type="text" id="refund-reference" class="form-control" wire:model="refundReference" maxlength="{{ App\Models\MembershipRefund::REFERENCE_MAX }}">
                      @error('refundReference') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <small class="text-muted">The refund lowers membership revenue on the refund date. It can't be changed later.</small>
                @endif
              @endif
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Keep membership</button>
              <button type="submit" class="btn btn-danger" wire:loading.attr="disabled" wire:target="cancel">
                <span wire:loading wire:target="cancel" class="spinner-border spinner-border-sm me-1"></span>
                Cancel membership
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
