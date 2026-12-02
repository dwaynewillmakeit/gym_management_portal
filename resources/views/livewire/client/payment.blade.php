<div>
  <div class="card">
    <h5 class="card-header">Payments</h5>

    @if($canView)
      <div class="text-end pe-5 mb-3">
        @if(! $client->isActive())
          {{-- Inactive clients can't be sold a membership until reactivated (R18). --}}
        @elseif($client->memberships()->exists())
          @can('renew memberships')
            <a href="{{ route('memberships.renew', ['client' => $client->id]) }}" class="btn btn-secondary">Renew Membership</a>
          @endcan
        @else
          @can('purchase memberships')
            <a href="{{ route('memberships.purchase', ['client' => $client->id]) }}" class="btn btn-secondary">Purchase Membership</a>
          @endcan
        @endif
      </div>

      <div class="table-responsive text-nowrap mb-5">
        <table class="table">
          <thead>
          <tr class="text-nowrap">
            <th>Date Paid</th>
            <th>Period Start</th>
            <th>Period End</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Membership</th>
            <th></th>
          </tr>
          </thead>
          <tbody>
          @forelse($paymentRecords as $paymentRecord)
            <tr wire:key="payment-{{ $paymentRecord->id }}">
              <td>{{date('M d, Y',strtotime($paymentRecord->date_paid))}}</td>
              <td>{{date('M d, Y',strtotime($paymentRecord->period_start))}}</td>
              <td>{{date('M d, Y',strtotime($paymentRecord->period_end))}}</td>
              <td>${{$paymentRecord->amount}}</td>
              <td>{{ $paymentRecord->methodLabel() ?? '—' }}</td>
              <td>
                @if($paymentRecord->membership_id)
                  @can('view memberships')
                    <a href="{{ route('memberships.show', ['membership' => $paymentRecord->membership_id]) }}">#{{ $paymentRecord->membership_id }}</a>
                  @else
                    #{{ $paymentRecord->membership_id }}
                  @endcan
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                @if($paymentRecord->isLinkedToMembership())
                  <span class="badge bg-label-secondary" title="Payments for a membership can't be edited">Locked</span>
                @else
                  @can('update', $paymentRecord)
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#addEditPaymentModal"
                            wire:click="openAddEditPaymentModal({{$paymentRecord->id}})">
                      Edit
                    </button>
                  @endcan
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center h3">No record found</td>

            </tr>
          @endforelse

          </tbody>
        </table>
      </div>
      {{$paymentRecords->links()}}

    @else
      <h5 class="text-center text-secondary m-5">You don't have permission to view payments records</h5>

    @endif


  </div>

  {{--  Add Edit Modal--}}
  <div class="modal fade" id="addEditPaymentModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" >{{ $paymentRecordId ? 'Edit Payment' : 'Record Payment' }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"
                  aria-label="Close" wire:click="closeAddEditPaymentModal"></button>
        </div>
        <div class="modal-body">
          <form wire:submit="savePaymentRecord">
            <div class="row  ">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="name" class="form-label">Date Paid</label>
                  <input type="date" class="form-control" wire:model="form.date_paid"/>
                  @error('form.date_paid') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="name" class="form-label">Period Start</label>
                  <input type="date" class="form-control" wire:model="form.period_start"/>
                  @error('form.period_start') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="name" class="form-label">Period End</label>
                  <input type="date" class="form-control" wire:model="form.period_end"/>
                  @error('form.period_end') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="name" class="form-label">Amount</label>
                  <input type="number" class="form-control" wire:model="form.amount"
                  >
                  @error('form.amount') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
              </div>
            </div>

          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"
                  wire:click="closeAddEditPaymentModal">Close
          </button>
          <button class="btn btn-primary" wire:click="savePaymentRecord">Save changes</button>
        </div>
      </div>
    </div>
  </div>
  {{--  End Add Edit Modal--}}
</div>

