<?php

namespace Tests\Feature\Memberships;

use App\Actions\Memberships\PurchaseMembership;
use App\Livewire\Membership\Purchase;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-02 15:00:00'); // Dec 2 in Jamaica
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seller(string ...$extra)
    {
        return $this->userWithPermissions('purchase memberships', 'view clients', ...$extra);
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'start_date' => '2026-12-02',
            'end_date' => null,
            'agreed_price' => null,
            'override_reason' => null,
            'amount_received' => '5000',
            'date_paid' => '2026-12-02',
            'method' => 'cash',
            'reference' => null,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid(),
        ], $overrides);
    }

    private function buy($user, Client $client, MembershipPlan $plan, array $overrides = [], string $source = Membership::SOURCE_PURCHASE): Membership
    {
        return app(PurchaseMembership::class)->handle($user, $client, $plan->id, $this->data($overrides), $source);
    }

    private function assertRejected(callable $fn, string $field): void
    {
        try {
            $fn();
            $this->fail("Expected a validation error on {$field}.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors(), json_encode($e->errors()));
        }
    }

    public function test_daily_weekly_and_monthly_purchases_calculate_dates(): void
    {
        $user = $this->seller();

        foreach ([
            [MembershipPlan::factory()->daily()->create(['price' => '500.00']), '500', '2026-12-02'],
            [MembershipPlan::factory()->weekly()->create(['price' => '2000.00']), '2000', '2026-12-08'],
            [MembershipPlan::factory()->create(['price' => '5000.00']), '5000', '2027-01-01'],
        ] as [$plan, $amount, $expectedEnd]) {
            $client = Client::factory()->create();
            $m = $this->buy($user, $client, $plan, ['amount_received' => $amount]);

            $this->assertSame('2026-12-02', $m->start_date->format('Y-m-d'));
            $this->assertSame($expectedEnd, $m->end_date->format('Y-m-d'));
            $this->assertFalse($m->end_date_adjusted);
            $this->assertSame($plan->name, $m->plan_name);
            $this->assertSame((string) $plan->price, $m->standard_price);
            $this->assertSame((string) $plan->price, $m->agreed_price);
            $this->assertSame(Membership::SOURCE_PURCHASE, $m->source);
            $this->assertSame($user->id, (int) $m->created_by);

            $payment = $m->payment;
            $this->assertNotNull($payment);
            $this->assertSame($client->id, (int) $payment->client_id);
            $this->assertEquals($plan->price, $payment->amount);
            $this->assertSame('2026-12-02', $payment->period_start);
            $this->assertSame($expectedEnd, $payment->period_end);
            $this->assertSame('cash', $payment->method);
            $this->assertSame($user->id, (int) $payment->created_by);
        }
    }

    public function test_staff_can_adjust_the_end_date_and_it_is_recorded(): void
    {
        $plan = MembershipPlan::factory()->create();
        $m = $this->buy($this->seller(), Client::factory()->create(), $plan, ['end_date' => '2026-12-31']);

        $this->assertSame('2026-12-31', $m->end_date->format('Y-m-d'));
        $this->assertTrue($m->end_date_adjusted);
        $this->assertSame('2026-12-24', $m->warn_from_date->format('Y-m-d'));

        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan, ['end_date' => '2026-12-01']), 'form.end_date');
    }

    public function test_full_payment_is_required_exactly(): void
    {
        $plan = MembershipPlan::factory()->create(['price' => '5000.00']);
        $client = Client::factory()->create();
        $user = $this->seller();

        foreach (['4999.99', '0', '5000.01', '6000', 'abc', '', '-5000'] as $amount) {
            $this->assertRejected(fn () => $this->buy($user, $client, $plan, ['amount_received' => $amount]), 'form.amount_received');
        }

        $this->buy($user, $client, $plan, ['amount_received' => '5000.00']);
        $this->assertSame(1, Membership::count());
        $this->assertSame(1, PaymentRecord::count());
    }

    public function test_inactive_or_missing_plans_are_rejected(): void
    {
        $plan = MembershipPlan::factory()->inactive()->create();

        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan), 'form.plan_id');
        $this->assertRejected(fn () => app(PurchaseMembership::class)->handle($this->seller(), Client::factory()->create(), 999, $this->data()), 'form.plan_id');
        $this->assertSame(0, Membership::count());
    }

    public function test_price_override_requires_permission_and_reason(): void
    {
        $plan = MembershipPlan::factory()->create(['price' => '5000.00']);

        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan,
            ['agreed_price' => '4000', 'amount_received' => '4000', 'override_reason' => 'Promo']), 'form.agreed_price');

        $manager = $this->seller('override membership prices');
        $this->assertRejected(fn () => $this->buy($manager, Client::factory()->create(), $plan,
            ['agreed_price' => '4000', 'amount_received' => '4000']), 'form.override_reason');

        $m = $this->buy($manager, Client::factory()->create(), $plan,
            ['agreed_price' => '4000', 'amount_received' => '4000', 'override_reason' => 'Student discount']);
        $this->assertSame('4000.00', $m->agreed_price);
        $this->assertSame('5000.00', $m->standard_price);
        $this->assertSame('Student discount', $m->price_override_reason);
        $this->assertEquals(4000, $m->payment->amount);
    }

    public function test_backdating_requires_permission(): void
    {
        $plan = MembershipPlan::factory()->create();

        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan, ['start_date' => '2026-12-01']), 'form.start_date');

        $m = $this->buy($this->seller('backdate memberships'), Client::factory()->create(), $plan, ['start_date' => '2026-12-01']);
        $this->assertSame('2026-12-31', $m->end_date->format('Y-m-d'));
    }

    public function test_future_dated_memberships_are_allowed(): void
    {
        $m = $this->buy($this->seller(), Client::factory()->create(), MembershipPlan::factory()->create(), ['start_date' => '2027-01-15']);
        $this->assertSame('upcoming', $m->status()->value);
    }

    public function test_payment_date_cannot_be_in_the_future_and_method_must_be_known(): void
    {
        $plan = MembershipPlan::factory()->create();
        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan, ['date_paid' => '2026-12-03']), 'form.date_paid');
        $this->assertRejected(fn () => $this->buy($this->seller(), Client::factory()->create(), $plan, ['method' => 'bitcoin']), 'form.method');
    }

    public function test_overlapping_memberships_are_rejected_but_cancelled_ones_do_not_block(): void
    {
        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();
        $user = $this->seller();

        $first = $this->buy($user, $client, $plan); // Dec 2 - Jan 1

        $this->assertRejected(fn () => $this->buy($user, $client, $plan, ['start_date' => '2027-01-01']), 'form.start_date');
        $this->assertRejected(fn () => $this->buy($user, $client, $plan, ['start_date' => '2026-12-15']), 'form.start_date');

        // Back-to-back is fine.
        $this->buy($user, $client, $plan, ['start_date' => '2027-01-02']);

        // Another client is unaffected.
        $this->buy($user, Client::factory()->create(), $plan);

        $first->forceFill(['cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancellation_reason' => 'x'])->save();
        $this->buy($user, $client, $plan, ['start_date' => '2026-12-10', 'end_date' => '2027-01-01']);

        $this->assertSame(4, Membership::count());
    }

    public function test_duplicate_submission_with_same_key_creates_one_sale(): void
    {
        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();
        $user = $this->seller();
        $data = $this->data();

        $a = app(PurchaseMembership::class)->handle($user, $client, $plan->id, $data);
        $b = app(PurchaseMembership::class)->handle($user, $client, $plan->id, $data);

        $this->assertTrue($a->is($b));
        $this->assertSame(1, Membership::count());
        $this->assertSame(1, PaymentRecord::count());
    }

    public function test_key_reused_for_another_client_is_rejected(): void
    {
        $plan = MembershipPlan::factory()->create();
        $data = $this->data();
        app(PurchaseMembership::class)->handle($this->seller(), Client::factory()->create(), $plan->id, $data);

        $this->assertRejected(fn () => app(PurchaseMembership::class)->handle($this->seller(), Client::factory()->create(), $plan->id, $data), 'form.plan_id');
    }

    public function test_payment_failure_rolls_back_the_membership(): void
    {
        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();

        // Make the payment insert fail.
        PaymentRecord::creating(function () {
            throw new \RuntimeException('Simulated payment failure');
        });

        try {
            $this->buy($this->seller(), $client, $plan);
            $this->fail('Expected failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated payment failure', $e->getMessage());
        } finally {
            PaymentRecord::flushEventListeners();
            PaymentRecord::boot();
        }

        $this->assertSame(0, Membership::count());
        $this->assertSame(0, DB::table('payment_records')->count());
    }

    public function test_component_purchase_flow(): void
    {
        $user = $this->seller('view memberships');
        $plan = MembershipPlan::factory()->weekly()->create(['price' => '2000.00']);
        $client = Client::factory()->create(['name' => 'Alicia Brown']);

        $component = Livewire::actingAs($user)->test(Purchase::class)
            ->set('clientSearch', 'Alicia')
            ->assertSee('Alicia Brown')
            ->call('selectClient', $client->id)
            ->set('form.plan_id', (string) $plan->id)
            ->assertSet('form.end_date', '2026-12-08')
            ->assertSet('form.agreed_price', '2000.00')
            ->set('form.amount_received', '2000')
            ->call('save')
            ->assertHasNoErrors();

        $m = Membership::firstOrFail();
        $component->assertRedirect(route('memberships.show', ['membership' => $m->id]));
        $this->assertSame($client->id, (int) $m->client_id);

        // Submitting the same loaded form again does not sell twice.
        $component->call('save');
        $this->assertSame(1, Membership::count());
    }

    public function test_component_shows_validation_errors(): void
    {
        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($this->seller())->test(Purchase::class)
            ->call('selectClient', $client->id)
            ->set('form.plan_id', (string) $plan->id)
            ->set('form.amount_received', '100')
            ->call('save')
            ->assertHasErrors(['form.amount_received']);

        $this->assertSame(0, Membership::count());
    }

    public function test_purchase_requires_permission(): void
    {
        $this->actingAs($this->userWithPermissions('view memberships'))->get('/memberships/purchase')->assertForbidden();

        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();
        $seller = $this->seller();
        $component = Livewire::actingAs($seller)->test(Purchase::class)
            ->call('selectClient', $client->id)
            ->set('form.plan_id', (string) $plan->id)
            ->set('form.amount_received', '5000');

        $seller->revokePermissionTo('purchase memberships');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $component->call('save')->assertForbidden();
        $this->assertSame(0, Membership::count());
    }

    public function test_tampered_client_id_must_exist(): void
    {
        $plan = MembershipPlan::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($this->seller())->test(Purchase::class)
            ->set('clientId', 999999)
            ->set('form.plan_id', (string) $plan->id)
            ->set('form.amount_received', '5000')
            ->call('save'));
    }

    /**
     * SQLite serialises writers, so this does not prove MySQL row locking;
     * it checks the overlap check runs inside the protected transaction
     * (two sequential sales racing for the same period: only one succeeds).
     */
    public function test_second_competing_sale_for_same_period_is_rejected(): void
    {
        $plan = MembershipPlan::factory()->create();
        $client = Client::factory()->create();

        $this->buy($this->seller(), $client, $plan);
        $this->assertRejected(fn () => $this->buy($this->seller(), $client, $plan), 'form.start_date');
        $this->assertSame(1, Membership::count());
    }
}
