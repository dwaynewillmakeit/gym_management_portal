{{-- Membership plan status badge. Expects $plan. --}}
@if($plan->is_active)
  <span class="badge bg-label-success">Active</span>
@else
  <span class="badge bg-label-secondary">Inactive</span>
@endif
