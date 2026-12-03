<?php

namespace Tests\Feature\Memberships;

use App\Livewire\Membership\Overview;
use App\Livewire\Membership\Show;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Support\Finance\FinanceSummary;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipRefundTest extends TestCase
{
    use RefreshDatabase;

    private const CAN_REFUND = ['view memberships', 'cancel memberships', 'refund memberships', 'view payment records'];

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

    private function paidMembership(string $amount = '5000.00', string $paidOn = '2026-12-01'): Membership
    {
        $m = Membership::factory()->period('2026-12-01', '2026-12-31')->create(['agreed_price' => $amount]);
        PaymentRecord::factory()->create([
            'client_id' => $m->client_id, 'membership_id' => $m->id, 'amount' => $amount, 'date_paid' => $paidOn,
            'period_start' => '2026-12-01', 'period_end' => '2026-12-31', 'method' => 'cash',
        ]);

        return $m;
    }

    private function cancelWithRefund($user, Membership $m, array $set)
    {
        $c = Livewire::actingAs($user)->test(Show::class, ['membership' => $m])
            ->set('cancellationReason', 'Moved away')
            ->set('refund', true);
        foreach ($set as $k => $v) {
            $c->set($k, $v);
        }

        return $c->call('cancel');
    }

    public function test_ticking_refund_prefills_full_amount_today_and_payment_method(): void
    {
        $user = $this->userWithPermissions(...self::CAN_REFUND);
        $m = $this->paidMembership();

        Livewire::actingAs($user)->test(Show::class, ['membership' => $m])
            ->assertSee('Refund (paid $5,000.00')
            ->set('refund', true)
            ->assertSet('refundAmount', '5000.00')
            ->assertSet('refundedOn', '2026-12-10')
            ->assertSet('refundMethod', 'cash');
    }

    public function test_full_and_partial_refunds_are_recorded_with_the_cancellation(): void
    {
        $user = $this->userWithPermissions(...self::CAN_REFUND);
        $full = $this->paidMembership();
        $this->cancelWithRefund($user, $full, ['refundAmount' => '5000.00', 'refundedOn' => '2026-12-10', 'refundReference' => 'R-1'])
            ->assertHasNoErrors();

        $refund = $full->fresh()->refund;
        $this->assertNotNull($full->fresh()->cancelled_at);
        $this->assertSame('5000.00', $refund->amount);
        $this->assertSame('2026-12-10', $refund->refunded_on->format('Y-m-d'));
        $this->assertSame('cash', $refund->method);
        $this->assertSame('R-1', $refund->reference);
        $this->assertSame($full->payment->id, (int) $refund->payment_record_id);
        $this->assertSame($user->id, (int) $refund->created_by);
        $this->assertNull($full->payment->fresh()->deleted_at, 'The payment record is kept.');

        $partial = $this->paidMembership();
        $this->cancelWithRefund($user, $partial, ['refundAmount' => '1250.5', 'refundedOn' => '2026-12-05'])->assertHasNoErrors();
        $this->assertSame('1250.50', $partial->fresh()->refund->amount);

        $this->get(route('memberships.show', ['membership' => $partial->id]))->assertOk()->assertSee('Refunded $1,250.50');
    }

    public function test_refund_amount_and_date_are_validated(): void
    {
        $user = $this->userWithPermissions(...self::CAN_REFUND);
        $m = $this->paidMembership('5000.00', '2026-12-03');

        foreach ([
            [['refundAmount' => '5000.01', 'refundedOn' => '2026-12-10'], 'refundAmount'],
            [['refundAmount' => '0', 'refundedOn' => '2026-12-10'], 'refundAmount'],
            [['refundAmount' => '12.345', 'refundedOn' => '2026-12-10'], 'refundAmount'],
            [['refundAmount' => '100', 'refundedOn' => '2026-12-11'], 'refundedOn'],   // future
            [['refundAmount' => '100', 'refundedOn' => '2026-12-02'], 'refundedOn'],   // before payment
            [['refundAmount' => '100', 'refundedOn' => '2026-12-10', 'refundMethod' => 'bitcoin'], 'refundMethod'],
        ] as [$input, $field]) {
            $this->cancelWithRefund($user, $m, $input)->assertHasErrors([$field]);
            $this->assertNull($m->fresh()->cancelled_at, "Nothing saved when {$field} is invalid.");
        }
        $this->assertSame(0, MembershipRefund::count());
    }

    public function test_refund_needs_its_own_permission_and_a_payment(): void
    {
        $m = $this->paidMembership();
        $cancelOnly = $this->userWithPermissions('view memberships', 'cancel memberships', 'view payment records');
        $this->cancelWithRefund($cancelOnly, $m, ['refundAmount' => '100', 'refundedOn' => '2026-12-10'])->assertForbidden();
        $this->assertNull($m->fresh()->cancelled_at);

        Livewire::actingAs($cancelOnly)->test(Show::class, ['membership' => $m])->assertDontSee('Refund (paid');

        $user = $this->userWithPermissions(...self::CAN_REFUND);
        $unpaid = Membership::factory()->period('2026-12-01', '2026-12-31')->create();
        $this->cancelWithRefund($user, $unpaid, ['refundAmount' => '100', 'refundedOn' => '2026-12-10'])->assertHasErrors(['refundAmount']);
        $this->assertNull($unpaid->fresh()->cancelled_at);
    }

    public function test_refunds_reduce_income_on_the_refund_date(): void
    {
        $user = $this->userWithPermissions(...self::CAN_REFUND);
        $m = $this->paidMembership('5000.00', '2026-11-20');
        $this->cancelWithRefund($user, $m, ['refundAmount' => '2000', 'refundedOn' => '2026-12-04'])->assertHasNoErrors();

        $nov = FinanceSummary::forPeriod('2026-11-01', '2026-11-30');
        $this->assertSame([500000, 0, 500000], [$nov['membershipGrossCents'], $nov['refundCents'], $nov['membershipCents']]);

        $dec = FinanceSummary::forPeriod('2026-12-01', '2026-12-31');
        $this->assertSame([0, 200000, -200000], [$dec['membershipGrossCents'], $dec['refundCents'], $dec['membershipCents']]);
        $this->assertSame(-200000, $dec['incomeCents']);

        $viewer = $this->userWithPermissions('view memberships', 'view payment records');
        Livewire::actingAs($viewer)->test(Overview::class)->assertSee('−$2,000.00');
    }
}
