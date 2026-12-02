@php use App\Support\Money; use App\Enums\MembershipStatus; @endphp
<div>
  <div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Membership</h5>
      @if($canView && $client->isActive())
        <div>
          @if($hasAny)
            @can('renew memberships')
              <a href="{{ route('memberships.renew', ['client' => $client->id]) }}" class="btn btn-sm btn-secondary">Renew Membership</a>
            @endcan
          @else
            @can('purchase memberships')
              <a href="{{ route('memberships.purchase', ['client' => $client->id]) }}" class="btn btn-sm btn-secondary">Purchase Membership</a>
            @endcan
          @endif
        </div>
      @endif
    </div>

    @if(! $canView)
      <h5 class="text-center text-secondary m-5">You don't have permission to view memberships</h5>
    @else
      <div class="card-body">
        @if($current)
          @php $currentStatus = $current->status($today); @endphp
          <div class="row">
            <div class="col-sm-6 col-md-3 mb-3">
              <small class="text-muted d-block">Status</small>
              <span class="badge {{ $status->badgeClass() }}">{{ $status->label() }}</span>
            </div>
            <div class="col-sm-6 col-md-3 mb-3">
              <small class="text-muted d-block">{{ $currentStatus === MembershipStatus::Expired ? 'Last plan' : 'Current plan' }}</small>
              <h6 class="mb-0"><a href="{{ route('memberships.show', ['membership' => $current->id]) }}">{{ $current->plan_name }}</a></h6>
            </div>
            <div class="col-sm-6 col-md-2 mb-3">
              <small class="text-muted d-block">Start</small>
              <h6 class="mb-0">{{ $current->start_date->format('M d, Y') }}</h6>
            </div>
            <div class="col-sm-6 col-md-2 mb-3">
              <small class="text-muted d-block">Expiry</small>
              <h6 class="mb-0">{{ $current->end_date->format('M d, Y') }}</h6>
            </div>
            <div class="col-sm-6 col-md-2 mb-3">
              <small class="text-muted d-block">Days remaining</small>
              <h6 class="mb-0">{{ $currentStatus === MembershipStatus::Active ? $current->remainingDays($today) : '—' }}</h6>
            </div>
          </div>
          @if($upcoming->isNotEmpty())
            <div class="alert alert-info mb-0">
              Next:
              @foreach($upcoming as $u)
                {{ $u->plan_name }} from {{ $u->start_date->format('M d, Y') }} to {{ $u->end_date->format('M d, Y') }}@if(! $loop->last); @endif
              @endforeach
            </div>
          @endif
        @else
          <p class="text-muted mb-0">
            <span class="badge {{ $status->badgeClass() }}">{{ $status->label() }}</span>
            {{ $hasAny ? 'All of this client\'s memberships were cancelled.' : 'This client has no membership yet.' }}
          </p>
        @endif
      </div>

      @if($history && $history->total() > 0)
        <div class="table-responsive text-nowrap">
          <table class="table table-sm">
            <thead>
            <tr><th>Plan</th><th>Period</th><th>Price</th>@if($canViewPayments)<th>Paid</th>@endif<th>Status</th><th></th></tr>
            </thead>
            <tbody>
            @foreach($history as $m)
              <tr wire:key="client-membership-{{ $m->id }}">
                <td>{{ $m->plan_name }}</td>
                <td>{{ $m->start_date->format('M d, Y') }} to {{ $m->end_date->format('M d, Y') }}</td>
                <td>{{ Money::format($m->agreed_price) }}</td>
                @if($canViewPayments)
                  <td>{{ $m->payment ? \Carbon\Carbon::parse($m->payment->date_paid)->format('M d, Y') . ' · ' . ($m->payment->methodLabel() ?? '—') : '—' }}</td>
                @endif
                <td><span class="badge {{ $m->status($today)->badgeClass() }}">{{ $m->status($today)->label() }}</span></td>
                <td><a href="{{ route('memberships.show', ['membership' => $m->id]) }}" class="btn btn-sm btn-outline-primary">Details</a></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        {{ $history->links() }}
      @endif
    @endif
  </div>
</div>
