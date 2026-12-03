<?php

namespace Tests\Feature\Authorization;

use App\Livewire\Client\Payment;
use App\Models\Client;
use App\Models\PaymentRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_record_a_payment_without_add_permission(): void
    {
        $user = $this->userWithPermissions('view payment records');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Payment::class, ['client' => $client])
            ->set('form.date_paid', '2026-02-01')
            ->set('form.period_start', '2026-02-01')
            ->set('form.period_end', '2026-02-28')
            ->set('form.amount', '5000')
            ->call('savePaymentRecord')
            ->assertForbidden();

        $this->assertSame(0, PaymentRecord::count());
    }

    /**
     * MVP 01 (decision C21): payments are recorded through membership purchase
     * or renewal. The client profile no longer creates standalone payments,
     * even for users with "add payment records" or admins.
     */
    public function test_standalone_payments_can_no_longer_be_created(): void
    {
        $client = Client::factory()->create();

        foreach ([$this->userWithPermissions('view payment records', 'add payment records'), $this->adminUser()] as $user) {
            Livewire::actingAs($user)->test(Payment::class, ['client' => $client])
                ->call('openAddEditPaymentModal')
                ->assertForbidden();

            Livewire::actingAs($user)->test(Payment::class, ['client' => $client])
                ->set('form.date_paid', '2026-02-01')
                ->set('form.period_start', '2026-02-01')
                ->set('form.period_end', '2026-02-28')
                ->set('form.amount', '5000')
                ->call('savePaymentRecord')
                ->assertForbidden();
        }

        $this->assertSame(0, PaymentRecord::count());
    }

    public function test_cannot_open_or_move_another_clients_payment(): void
    {
        $user = $this->userWithPermissions('view payment records', 'edit payment records');
        $thisClient = Client::factory()->create();
        $otherPayment = PaymentRecord::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)
            ->test(Payment::class, ['client' => $thisClient])
            ->call('openAddEditPaymentModal', $otherPayment->id));

        $this->assertNotSame($thisClient->id, (int) $otherPayment->fresh()->client_id);
    }

    public function test_cannot_edit_without_edit_permission(): void
    {
        $user = $this->userWithPermissions('view payment records', 'add payment records');
        $payment = PaymentRecord::factory()->create();

        Livewire::actingAs($user)->test(Payment::class, ['client' => $payment->client])
            ->call('openAddEditPaymentModal', $payment->id)
            ->assertForbidden();
    }

    public function test_period_end_before_start_and_non_positive_amounts_are_rejected_when_editing(): void
    {
        $user = $this->userWithPermissions('view payment records', 'edit payment records');
        $payment = PaymentRecord::factory()->create(['amount' => '5000.00']);

        Livewire::actingAs($user)->test(Payment::class, ['client' => $payment->client])
            ->call('openAddEditPaymentModal', $payment->id)
            ->set('form.period_start', '2026-02-28')
            ->set('form.period_end', '2026-02-01')
            ->set('form.amount', '0')
            ->call('savePaymentRecord')
            ->assertHasErrors(['form.period_end', 'form.amount']);

        $this->assertEquals(5000, $payment->fresh()->amount);
    }

    public function test_editing_keeps_the_original_creator(): void
    {
        $payment = PaymentRecord::factory()->create();
        $creatorId = (int) $payment->created_by;
        $editor = $this->userWithPermissions('view payment records', 'edit payment records');

        Livewire::actingAs($editor)->test(Payment::class, ['client' => $payment->client])
            ->call('openAddEditPaymentModal', $payment->id)
            ->set('form.amount', '6500')
            ->call('savePaymentRecord')
            ->assertHasNoErrors();

        $payment->refresh();
        $this->assertEquals(6500, $payment->amount);
        $this->assertSame($creatorId, (int) $payment->created_by);
        $this->assertSame($editor->id, (int) $payment->updated_by);
    }

    /** The dashboard's payment list was removed in MVP 15 (C78); money figures need `view finance summary` (DashboardTest). */
    public function test_dashboard_does_not_leak_payment_totals(): void
    {
        PaymentRecord::factory()->create(['amount' => 12345.67, 'date_paid' => now()->format('Y-m-d')]);

        $clerk = $this->userWithPermissions('view clients');
        $this->actingAs($clerk)->get('/')->assertOk()->assertDontSee('12345.67')->assertDontSee('12,345.67');

        $cashier = $this->userWithPermissions('view payment records');
        $this->actingAs($cashier)->get('/')->assertOk()->assertDontSee('12345.67')->assertDontSee('12,345.67');
    }
}
