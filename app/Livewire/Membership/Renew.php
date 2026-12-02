<?php

namespace App\Livewire\Membership;

/**
 * Renewal screen: same form and rules as Purchase, with the client fixed and
 * the previous membership shown. Creates a new membership record (source
 * "renewal"); history is never overwritten.
 */
class Renew extends Purchase
{
  protected function isRenewal(): bool
  {
    return true;
  }
}
