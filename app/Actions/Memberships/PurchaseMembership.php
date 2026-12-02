<?php

namespace App\Actions\Memberships;

use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipPeriod;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Sells a membership (new purchase or renewal) with its single full payment.
 * The only place memberships are created by staff, so purchase and renewal
 * share every rule:
 *
 * - The plan and its price are re-read from the database; the plan must be active.
 * - Dates: the end date defaults to the plan period (MembershipPeriod); staff may
 *   adjust it (recorded as end_date_adjusted). Start dates before today need
 *   "backdate memberships".
 * - Price: the plan price unless the actor has "override membership prices"
 *   and gives a reason. The amount received must equal the agreed price
 *   exactly (no partial payments or overpayments).
 * - No overlap with another non-cancelled membership of the same client.
 * - Membership and payment are written in one transaction, with the client row
 *   locked (SELECT ... FOR UPDATE on MySQL) so competing sales for the same
 *   client are serialised and the overlap check can't race.
 * - The idempotency key (unique column) makes a repeated submit return the
 *   first result instead of selling twice.
 *
 * Validation errors use the "form.*" keys of MembershipPurchaseForm.
 */
class PurchaseMembership
{
    /**
     * @param array{
     *   start_date:string, end_date?:?string, agreed_price?:?string, override_reason?:?string,
     *   amount_received:string, date_paid:string, method:string, reference?:?string, notes?:?string,
     *   idempotency_key:string
     * } $data
     */
    public function handle(User $actor, Client $client, int $planId, array $data, string $source = Membership::SOURCE_PURCHASE): Membership
    {
        if (! in_array($source, [Membership::SOURCE_PURCHASE, Membership::SOURCE_RENEWAL], true)) {
            throw new \InvalidArgumentException('Invalid source.');
        }

        $key = (string) ($data['idempotency_key'] ?? '');
        if ($key === '' || strlen($key) > 64) {
            throw ValidationException::withMessages(['form.plan_id' => 'This form has expired. Reload the page and try again.']);
        }

        if ($existing = $this->alreadyProcessed($key, $client)) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $client, $planId, $data, $source, $key) {
                // Serialise all sales for this client.
                $locked = Client::whereKey($client->id)->lockForUpdate()->firstOrFail();

                if ($existing = $this->alreadyProcessed($key, $client)) {
                    return $existing;
                }

                // Decisions R18: reactivate an inactive client before selling to them.
                if (! $locked->isActive()) {
                    throw ValidationException::withMessages([
                        'form.client' => 'This client is inactive. Reactivate the client on their profile before selling a membership.',
                    ]);
                }

                $terms = $this->resolveTerms($actor, $client, $planId, $data);

                $membership = new Membership();
                $membership->forceFill([
                    'client_id' => $client->id,
                    'membership_plan_id' => $terms['plan']->id,
                    'plan_name' => $terms['plan']->name,
                    'duration_unit' => $terms['plan']->duration_unit,
                    'duration_value' => $terms['plan']->duration_value,
                    'standard_price' => Money::fromCents($terms['standard_cents']),
                    'agreed_price' => Money::fromCents($terms['agreed_cents']),
                    'price_override_reason' => $terms['override_reason'],
                    'start_date' => $terms['start'],
                    'end_date' => $terms['end'],
                    'end_date_adjusted' => $terms['end_adjusted'],
                    'warn_from_date' => MembershipPeriod::warnFrom($terms['end'], $terms['plan']->expiry_warning_days),
                    'source' => $source,
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);
                $membership->save();

                $payment = new PaymentRecord();
                $payment->forceFill([
                    'client_id' => $client->id,
                    'membership_id' => $membership->id,
                    'date_paid' => $terms['date_paid'],
                    'period_start' => $terms['start']->format('Y-m-d'),
                    'period_end' => $terms['end']->format('Y-m-d'),
                    'amount' => Money::fromCents($terms['agreed_cents']),
                    'method' => $terms['method'],
                    'reference' => $this->clean($data['reference'] ?? null, 100),
                    'notes' => $this->clean($data['notes'] ?? null, 1000),
                    'created_by' => $actor->id,
                ]);
                $payment->save();

                return $membership;
            });
        } catch (QueryException $e) {
            // Two identical submissions raced past the first check: the unique
            // idempotency key rejected the second one. Return the first.
            if ($existing = $this->alreadyProcessed($key, $client)) {
                return $existing;
            }
            throw $e;
        }
    }

    private function alreadyProcessed(string $key, Client $client): ?Membership
    {
        $existing = Membership::where('idempotency_key', $key)->first();

        if ($existing && (int) $existing->client_id !== (int) $client->id) {
            throw ValidationException::withMessages(['form.plan_id' => 'This form has expired. Reload the page and try again.']);
        }

        return $existing;
    }

    private function resolveTerms(User $actor, Client $client, int $planId, array $data): array
    {
        $errors = [];
        $today = BusinessDate::today();

        $plan = MembershipPlan::whereKey($planId)->first();
        if (! $plan || ! $plan->is_active) {
            throw ValidationException::withMessages(['form.plan_id' => 'Select an active membership plan.']);
        }

        // Dates
        if (! BusinessDate::isValid($data['start_date'] ?? null)) {
            throw ValidationException::withMessages(['form.start_date' => 'Enter a valid start date.']);
        }
        $start = BusinessDate::parse($data['start_date']);
        $suggestedEnd = MembershipPeriod::endDate($plan->duration_unit, $plan->duration_value, $start);

        $endInput = $data['end_date'] ?? null;
        if ($endInput === null || $endInput === '') {
            $end = $suggestedEnd;
        } elseif (! BusinessDate::isValid($endInput)) {
            throw ValidationException::withMessages(['form.end_date' => 'Enter a valid end date.']);
        } else {
            $end = BusinessDate::parse($endInput);
        }

        if ($end->lt($start)) {
            $errors['form.end_date'] = 'The end date must be on or after the start date.';
        } elseif ($start->diffInDays($end) > 366 * 2) {
            $errors['form.end_date'] = 'The membership period is too long.';
        }

        if ($start->lt($today) && ! Gate::forUser($actor)->allows('backdate', Membership::class)) {
            $errors['form.start_date'] = 'You are not allowed to start a membership before today.';
        }

        // Price
        $standardCents = Money::toCents((string) $plan->price);
        $agreedInput = $data['agreed_price'] ?? null;
        $agreedCents = $standardCents;
        $overrideReason = null;

        if ($agreedInput !== null && $agreedInput !== '') {
            if (! Money::isValid($agreedInput) || Money::toCents($agreedInput) <= 0) {
                $errors['form.agreed_price'] = 'Enter a price greater than zero with at most two decimals.';
            } else {
                $agreedCents = Money::toCents($agreedInput);
            }
        }

        if ($agreedCents !== $standardCents) {
            if (! Gate::forUser($actor)->allows('overridePrice', Membership::class)) {
                $errors['form.agreed_price'] = 'You are not allowed to change the plan price.';
            }
            $overrideReason = $this->clean($data['override_reason'] ?? null, 500);
            if ($overrideReason === null) {
                $errors['form.override_reason'] = 'Give a reason for the price change.';
            }
        }

        // Payment: full amount only.
        $received = $data['amount_received'] ?? null;
        if (! Money::isValid($received)) {
            $errors['form.amount_received'] = 'Enter the amount received.';
        } elseif (Money::toCents($received) < $agreedCents) {
            $errors['form.amount_received'] = 'Memberships must be paid in full: the amount received is less than the price (' . Money::formatCents($agreedCents) . ').';
        } elseif (Money::toCents($received) > $agreedCents) {
            $errors['form.amount_received'] = 'The amount received is more than the price (' . Money::formatCents($agreedCents) . '). Record only the membership price.';
        }

        $datePaid = $data['date_paid'] ?? null;
        if (! BusinessDate::isValid($datePaid)) {
            $errors['form.date_paid'] = 'Enter a valid payment date.';
        } elseif (BusinessDate::parse($datePaid)->gt($today)) {
            $errors['form.date_paid'] = 'The payment date cannot be in the future.';
        }

        $method = $data['method'] ?? null;
        if (! array_key_exists((string) $method, config('gym.payment_methods'))) {
            $errors['form.method'] = 'Select a payment method.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        // Overlap (checked inside the client lock).
        $clash = Membership::where('client_id', $client->id)->overlapping($start, $end)->orderBy('start_date')->first();
        if ($clash) {
            throw ValidationException::withMessages([
                'form.start_date' => sprintf(
                    'This period overlaps the client\'s %s membership (%s to %s).',
                    $clash->plan_name,
                    $clash->start_date->format('M d, Y'),
                    $clash->end_date->format('M d, Y')
                ),
            ]);
        }

        return [
            'plan' => $plan,
            'start' => $start,
            'end' => $end,
            'end_adjusted' => ! $end->equalTo($suggestedEnd),
            'standard_cents' => $standardCents,
            'agreed_cents' => $agreedCents,
            'override_reason' => $overrideReason,
            'date_paid' => $datePaid,
            'method' => $method,
        ];
    }

    private function clean(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
