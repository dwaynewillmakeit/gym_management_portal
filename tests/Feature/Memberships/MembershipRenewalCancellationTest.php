<?php

namespace Tests\Feature\Memberships;

use App\Livewire\Client\Payment;
use App\Livewire\Membership\Renew;
use App\Livewire\Membership\Show;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipRenewalCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function withPayment(Membership $m): Membership
    {
        PaymentRecord::factory()->create([
            'client_id' => $m->client_id, 'membership_id' => $m->id, 'amount' => $m->agreed_price,
            'period_start' => $m->start_date->format('Y-m-d'), 'period_end' => $m->end_date->format('Y-m-d'),
        ]);

        return $m;
    }

    // ----- Renewal -----

    public function test_active_membership_renews_from_the_day_after_it_ends(): void
    {
        $user = $this->userWithPermissions('renew memberships', 'view memberships');
        $plan = MembershipPlan::factory()->create(['price' => '5000.00']);
        $current = Membership::factory()->forPlan($plan)->period('2026-11-20', '2026-12-19')->create();
        $client = $current->client;

        $this->actingAs($user)->get(route('memberships.renew', ['client' => $client->id]))
            ->assertOk()->assertSee('Renew Membership')->assertSee('Previous plan');

        $component = $this->renewComponent($user, $client)
            ->assertSet('form.start_date', '2026-12-20')
            ->assertSet('form.plan_id', (string) $plan->id)
            ->assertSet('form.end_date', '2027-01-19')
            ->set('form.amount_received', '5000')
            ->call('save')
            ->assertHasNoErrors();

        $renewal = Membership::latest('id')->first();
        $this->assertSame(Membership::SOURCE_RENEWAL, $renewal->source);
        $this->assertSame('2026-12-20', $renewal->start_date->format('Y-m-d'));
        $this->assertSame(['2026-11-20', '2026-12-19'], [$current->fresh()->start_date->format('Y-m-d'), $current->fresh()->end_date->format('Y-m-d')]);
        $this->assertSame(2, Membership::count());
    }

    public function test_expired_membership_renews_from_today_not_backdated(): void
    {
        $user = $this->userWithPermissions('renew memberships');
        $current = Membership::factory()->period('2026-10-01', '2026-10-31')->create();

        $this->renewComponent($user, $current->client)
            ->assertSet('form.start_date', '2026-12-10');
    }

    public function test_renewal_can_use_another_plan_and_current_price(): void
    {
        $user = $this->userWithPermissions('renew memberships');
        $old = MembershipPlan::factory()->create(['price' => '5000.00']);
        $current = Membership::factory()->forPlan($old)->period('2026-11-20', '2026-12-19')->create();
        $old->forceFill(['price' => '5500.00'])->save();
        $weekly = MembershipPlan::factory()->weekly()->create(['price' => '2000.00']);

        $this->renewComponent($user, $current->client)
            ->set('form.plan_id', (string) $weekly->id)
            ->assertSet('form.end_date', '2026-12-26')
            ->set('form.amount_received', '2000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('5000.00', $current->fresh()->agreed_price, 'Old purchase keeps its price.');
        $this->assertSame('2000.00', Membership::latest('id')->first()->agreed_price);
    }

    public function test_overlapping_renewal_is_rejected(): void
    {
        $user = $this->userWithPermissions('renew memberships');
        $plan = MembershipPlan::factory()->create();
        $current = Membership::factory()->forPlan($plan)->period('2026-11-20', '2026-12-19')->create();

        $this->renewComponent($user, $current->client)
            ->call('useStartDate', 'today')
            ->assertSet('form.start_date', '2026-12-10')
            ->set('form.amount_received', '5000')
            ->call('save')
            ->assertHasErrors(['form.start_date']);

        $this->assertSame(1, Membership::count());
    }

    public function test_renewal_requires_permission_and_a_previous_membership(): void
    {
        $client = Client::factory()->create();
        $this->actingAs($this->userWithPermissions('purchase memberships'))
            ->get(route('memberships.renew', ['client' => $client->id]))->assertForbidden();

        $this->actingAs($this->userWithPermissions('renew memberships', 'purchase memberships'))
            ->get(route('memberships.renew', ['client' => $client->id]))
            ->assertRedirect(route('memberships.purchase', ['client' => $client->id]));
    }

    private function renewComponent($user, Client $client)
    {
        return Livewire::actingAs($user)->test(Renew::class, ['client' => $client])
            ->assertSet('renewal', true);
    }

    // ----- Cancellation -----

    public function test_authorized_staff_can_cancel_with_a_reason(): void
    {
        $user = $this->userWithPermissions('view memberships', 'cancel memberships');
        $m = $this->withPayment(Membership::factory()->period('2026-12-01', '2026-12-31')->create());
        $paymentBefore = $m->payment->only(['amount', 'date_paid', 'period_start', 'period_end', 'deleted_at']);

        Livewire::actingAs($user)->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', '')
            ->call('cancel')
            ->assertHasErrors(['cancellationReason']);
        $this->assertNull($m->fresh()->cancelled_at);

        Livewire::actingAs($user)->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', 'Client moved overseas')
            ->call('cancel')
            ->assertHasNoErrors();

        $m->refresh();
        $this->assertNotNull($m->cancelled_at);
        $this->assertSame($user->id, (int) $m->cancelled_by);
        $this->assertSame('Client moved overseas', $m->cancellation_reason);
        $this->assertSame('cancelled', $m->status()->value);
        $this->assertFalse(Membership::activeOn()->whereKey($m->id)->exists());
        $this->assertSame($paymentBefore, $m->payment->fresh()->only(array_keys($paymentBefore)), 'Payment untouched, no refund.');
    }

    public function test_cancellation_requires_permission(): void
    {
        $m = Membership::factory()->create();

        Livewire::actingAs($this->userWithPermissions('view memberships'))->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', 'No reason')
            ->call('cancel')
            ->assertForbidden();

        $this->assertNull($m->fresh()->cancelled_at);
    }

    public function test_repeated_or_expired_cancellation_is_rejected_safely(): void
    {
        $admin = $this->adminUser();
        $m = Membership::factory()->create();

        Livewire::actingAs($admin)->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', 'First')->call('cancel')->assertHasNoErrors();
        $firstAt = $m->fresh()->cancelled_at;

        Livewire::actingAs($admin)->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', 'Second')->call('cancel')->assertHasErrors(['cancellationReason']);
        $this->assertSame('First', $m->fresh()->cancellation_reason);
        $this->assertEquals($firstAt, $m->fresh()->cancelled_at);

        $expired = Membership::factory()->period('2026-10-01', '2026-10-31')->create();
        Livewire::actingAs($admin)->test(Show::class, ['membership' => $expired])
            ->set('cancellationReason', 'Too late')->call('cancel')->assertHasErrors(['cancellationReason']);
        $this->assertNull($expired->fresh()->cancelled_at);
    }

    // ----- Linked payment protection -----

    public function test_linked_payments_cannot_be_edited_even_by_admins(): void
    {
        $m = $this->withPayment(Membership::factory()->create());
        $payment = $m->payment;

        foreach ([$this->userWithPermissions('view payment records', 'edit payment records'), $this->adminUser()] as $user) {
            Livewire::actingAs($user)->test(Payment::class, ['client' => $m->client])
                ->assertSee('Locked')
                ->call('openAddEditPaymentModal', $payment->id)
                ->assertForbidden();

            // The browser can't point the form at the payment either (locked property).
            try {
                Livewire::actingAs($user)->test(Payment::class, ['client' => $m->client])
                    ->set('paymentRecordId', $payment->id);
                $this->fail('Expected the locked property to reject the change.');
            } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertEquals($m->agreed_price, $payment->fresh()->amount);
        $this->assertFalse($this->userWithPermissions('edit payment records', 'delete payment records')->can('update', $payment));
        $this->assertFalse($this->userWithPermissions('edit payment records', 'delete payment records')->can('delete', $payment));
    }

    public function test_unlinked_legacy_payments_stay_editable(): void
    {
        $payment = PaymentRecord::factory()->create(['amount' => '5000.00']);
        $user = $this->userWithPermissions('view payment records', 'edit payment records');

        Livewire::actingAs($user)->test(Payment::class, ['client' => $payment->client])
            ->call('openAddEditPaymentModal', $payment->id)
            ->set('form.amount', '5200')
            ->call('savePaymentRecord')
            ->assertHasNoErrors();

        $this->assertEquals(5200, $payment->fresh()->amount);
    }
}
