<?php

namespace Tests\Feature\Finance;

use App\Livewire\Finance\Summary;
use App\Models\Client;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Support\BusinessDate;
use App\Support\Finance\FinanceSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function payment(string $date, string $amount): PaymentRecord
    {
        $payment = new PaymentRecord();
        $payment->forceFill([
            'client_id' => Client::factory()->create()->id,
            'date_paid' => $date,
            'period_start' => $date,
            'period_end' => $date,
            'amount' => $amount,
            'created_by' => User::factory()->create()->id,
        ])->save();

        return $payment;
    }

    private function seedPeriod(): array
    {
        $rent = FinanceCategory::factory()->create(['name' => 'Test rent']);
        $power = FinanceCategory::factory()->create(['name' => 'Test power']);
        $pt = FinanceCategory::factory()->income()->create(['name' => 'Test PT']);

        $this->payment('2026-11-01', '5000.00');
        $this->payment('2026-11-30', '2500.50');
        $this->payment('2026-10-31', '9999.00');                 // outside
        $this->payment('2026-11-15', '7777.00')->delete();       // deleted

        FinanceTransaction::factory()->income()->create(['finance_category_id' => $pt->id, 'occurred_on' => '2026-11-10', 'amount' => '3000.00']);
        FinanceTransaction::factory()->create(['finance_category_id' => $rent->id, 'occurred_on' => '2026-11-05', 'amount' => '8000.00']);
        FinanceTransaction::factory()->create(['finance_category_id' => $power->id, 'occurred_on' => '2026-11-20', 'amount' => '1200.25']);
        FinanceTransaction::factory()->create(['finance_category_id' => $power->id, 'occurred_on' => '2026-11-21', 'amount' => '300.00']);
        FinanceTransaction::factory()->create(['finance_category_id' => $power->id, 'occurred_on' => '2026-12-01', 'amount' => '444.00']);   // outside
        FinanceTransaction::factory()->create(['finance_category_id' => $rent->id, 'occurred_on' => '2026-11-06', 'amount' => '555.00'])->delete(); // deleted

        return compact('rent', 'power', 'pt');
    }

    public function test_period_totals_combine_membership_payments_and_other_income(): void
    {
        ['rent' => $rent, 'power' => $power] = $this->seedPeriod();

        $totals = FinanceSummary::forPeriod('2026-11-01', '2026-11-30');

        $this->assertSame(750050, $totals['membershipCents']);
        $this->assertSame(300000, $totals['otherIncomeCents']);
        $this->assertSame(1050050, $totals['incomeCents']);
        $this->assertSame(950025, $totals['expenseCents']);
        $this->assertSame(100025, $totals['netCents']);
        $this->assertSame([
            ['id' => $rent->id, 'name' => 'Test rent', 'cents' => 800000],
            ['id' => $power->id, 'name' => 'Test power', 'cents' => 150025],
        ], $totals['expenses']);
    }

    public function test_net_can_be_negative_and_empty_period_is_zero(): void
    {
        FinanceTransaction::factory()->create(['occurred_on' => '2026-11-05', 'amount' => '100.00']);

        $this->assertSame(-10000, FinanceSummary::forPeriod('2026-11-01', '2026-11-30')['netCents']);
        $this->assertSame(0, FinanceSummary::forPeriod('2025-01-01', '2025-01-31')['incomeCents']);
    }

    public function test_monthly_rows_cover_six_months_ending_this_month(): void
    {
        $this->seedPeriod();

        $rows = FinanceSummary::monthly(BusinessDate::parse('2026-12-15'), 6);

        $this->assertCount(6, $rows);
        $this->assertSame('2026-07', $rows[0]['month']->format('Y-m'));
        $this->assertSame('2026-12', $rows[5]['month']->format('Y-m'));
        $this->assertSame(1050050, $rows[4]['incomeCents']);
        $this->assertSame(-44400, $rows[5]['netCents']);
        $this->assertSame(999900, $rows[3]['incomeCents']);
    }

    public function test_page_requires_view_finance_summary(): void
    {
        $this->actingAs($this->userWithPermissions('view expenses', 'view income'))->get('/finance')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view finance summary'))->get('/finance')
            ->assertOk()->assertSee('Financial Summary')->assertSee('Membership payments');
    }

    public function test_finance_menu_is_permission_aware(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/clients')
            ->assertOk()->assertDontSee('/finance/expenses')->assertDontSee('Other Income');

        $this->actingAs($this->userWithPermissions('view clients', 'view expenses'))->get('/clients')
            ->assertOk()->assertSee('/finance/expenses')->assertDontSee('Other Income')->assertDontSee('/finance/categories');

        $this->actingAs($this->adminUser())->get('/finance')
            ->assertOk()->assertSee('/finance/expenses')->assertSee('Other Income')->assertSee('/finance/categories');
    }

    public function test_custom_period_and_invalid_range(): void
    {
        $this->seedPeriod();
        $user = $this->userWithPermissions('view finance summary');

        Livewire::actingAs($user)->test(Summary::class)
            ->set('period', 'custom')
            ->set('from', '2026-11-01')
            ->set('to', '2026-11-30')
            ->assertViewHas('totals', fn ($t) => $t['incomeCents'] === 1050050 && $t['expenseCents'] === 950025)
            ->assertSee('$10,500.50')
            ->set('from', '2026-12-01')
            ->assertSee('The start date is after the end date')
            ->set('from', 'not-a-date')
            ->assertSee('Enter a valid start and end date');
    }

    public function test_links_to_entry_lists_follow_permissions(): void
    {
        $this->seedPeriod();
        $user = $this->userWithPermissions('view finance summary');

        Livewire::actingAs($user)->test(Summary::class, ['period' => 'custom'])
            ->assertViewHas('canViewExpenses', false)
            ->assertDontSee(route('finance.expenses'));
    }
}
