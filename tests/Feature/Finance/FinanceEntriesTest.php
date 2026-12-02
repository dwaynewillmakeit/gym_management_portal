<?php

namespace Tests\Feature\Finance;

use App\Enums\FinanceType;
use App\Livewire\Finance\Expenses;
use App\Livewire\Finance\Income;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceEntriesTest extends TestCase
{
    use RefreshDatabase;

    private function fill($component, FinanceCategory $category, array $overrides = [])
    {
        $values = array_merge([
            'form.finance_category_id' => (string) $category->id,
            'form.occurred_on' => BusinessDate::today()->format('Y-m-d'),
            'form.amount' => '12500.50',
            'form.method' => 'bank_transfer',
            'form.party' => 'JPS',
            'form.reference' => 'INV-77',
            'form.description' => 'Electricity bill',
            'form.notes' => '',
        ], $overrides);

        foreach ($values as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    public function test_pages_require_their_own_view_permission(): void
    {
        $this->actingAs($this->userWithPermissions('view income'))->get('/finance/expenses')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view expenses'))->get('/finance/income')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view expenses'))->get('/finance/expenses')->assertOk();
        $this->actingAs($this->userWithPermissions('view income'))->get('/finance/income')->assertOk();
    }

    public function test_staff_can_add_an_expense(): void
    {
        $user = $this->userWithPermissions('view expenses', 'add expenses');
        $category = FinanceCategory::factory()->create();

        $this->fill(Livewire::actingAs($user)->test(Expenses::class)->call('openAddEditModal'), $category)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $entry = FinanceTransaction::firstOrFail();
        $this->assertSame(FinanceType::Expense, $entry->type);
        $this->assertSame($category->id, (int) $entry->finance_category_id);
        $this->assertSame('12500.50', $entry->amount);
        $this->assertSame('bank_transfer', $entry->method);
        $this->assertSame('JPS', $entry->party);
        $this->assertNull($entry->notes);
        $this->assertSame($user->id, (int) $entry->created_by);
    }

    public function test_staff_can_add_other_income(): void
    {
        $user = $this->userWithPermissions('view income', 'add income');
        $category = FinanceCategory::factory()->income()->create();

        $this->fill(Livewire::actingAs($user)->test(Income::class), $category, ['form.description' => 'PT session'])
            ->call('save')->assertHasNoErrors();

        $this->assertSame(FinanceType::Income, FinanceTransaction::firstOrFail()->type);
    }

    public function test_validation_rules(): void
    {
        $user = $this->userWithPermissions('view expenses', 'add expenses');
        $category = FinanceCategory::factory()->create();
        $incomeCategory = FinanceCategory::factory()->income()->create();
        $inactive = FinanceCategory::factory()->inactive()->create();
        $tomorrow = BusinessDate::today()->addDay()->format('Y-m-d');

        $cases = [
            [['form.amount' => '0'], 'form.amount'],
            [['form.amount' => '-5'], 'form.amount'],
            [['form.amount' => '10.555'], 'form.amount'],
            [['form.amount' => 'abc'], 'form.amount'],
            [['form.occurred_on' => $tomorrow], 'form.occurred_on'],
            [['form.occurred_on' => '1999-12-31'], 'form.occurred_on'],
            [['form.occurred_on' => '2026-02-30'], 'form.occurred_on'],
            [['form.finance_category_id' => (string) $incomeCategory->id], 'form.finance_category_id'],
            [['form.finance_category_id' => (string) $inactive->id], 'form.finance_category_id'],
            [['form.finance_category_id' => ''], 'form.finance_category_id'],
            [['form.method' => 'bitcoin'], 'form.method'],
            [['form.description' => ''], 'form.description'],
            [['form.party' => str_repeat('a', 151)], 'form.party'],
        ];

        foreach ($cases as [$overrides, $errorKey]) {
            $this->fill(Livewire::actingAs($user)->test(Expenses::class), $category, $overrides)
                ->call('save')->assertHasErrors([$errorKey]);
        }

        $this->assertSame(0, FinanceTransaction::count());
    }

    public function test_editing_keeps_a_category_deactivated_later(): void
    {
        $user = $this->userWithPermissions('view expenses', 'edit expenses');
        $category = FinanceCategory::factory()->create();
        $entry = FinanceTransaction::factory()->create(['finance_category_id' => $category->id]);
        $category->forceFill(['is_active' => false])->save();

        Livewire::actingAs($user)->test(Expenses::class)
            ->call('openAddEditModal', $entry->id)
            ->assertSet('form.finance_category_id', (string) $category->id)
            ->set('form.amount', '2000')
            ->call('save')
            ->assertHasNoErrors();

        $entry->refresh();
        $this->assertSame('2000.00', $entry->amount);
        $this->assertSame($user->id, (int) $entry->updated_by);

        // ...but another inactive category can't be picked.
        $otherInactive = FinanceCategory::factory()->inactive()->create();
        Livewire::actingAs($user)->test(Expenses::class)
            ->call('openAddEditModal', $entry->id)
            ->set('form.finance_category_id', (string) $otherInactive->id)
            ->call('save')
            ->assertHasErrors(['form.finance_category_id']);
    }

    public function test_delete_is_soft_and_records_who(): void
    {
        $user = $this->userWithPermissions('view expenses', 'delete expenses');
        $entry = FinanceTransaction::factory()->create();

        Livewire::actingAs($user)->test(Expenses::class)->call('delete', $entry->id)->assertRedirect();

        $this->assertSoftDeleted($entry);
        $this->assertSame($user->id, (int) FinanceTransaction::withTrashed()->find($entry->id)->deleted_by);
    }

    public function test_viewer_cannot_add_edit_or_delete(): void
    {
        $user = $this->userWithPermissions('view expenses');
        $category = FinanceCategory::factory()->create();
        $entry = FinanceTransaction::factory()->create(['finance_category_id' => $category->id]);

        Livewire::actingAs($user)->test(Expenses::class)->call('openAddEditModal')->assertForbidden();
        $this->fill(Livewire::actingAs($user)->test(Expenses::class), $category)->call('save')->assertForbidden();
        Livewire::actingAs($user)->test(Expenses::class)->call('openAddEditModal', $entry->id)->assertForbidden();
        Livewire::actingAs($user)->test(Expenses::class)->call('delete', $entry->id)->assertForbidden();

        $this->assertSame(1, FinanceTransaction::count());
        $this->assertNotSoftDeleted($entry);
    }

    public function test_income_permissions_do_not_cover_expenses(): void
    {
        $user = $this->userWithPermissions('view income', 'add income', 'edit income', 'delete income', 'view expenses');
        $expense = FinanceTransaction::factory()->create();

        Livewire::actingAs($user)->test(Expenses::class)->call('openAddEditModal')->assertForbidden();
        Livewire::actingAs($user)->test(Expenses::class)->call('delete', $expense->id)->assertForbidden();
        $this->assertNotSoftDeleted($expense);
    }

    public function test_an_expense_cannot_be_reached_through_the_income_screen(): void
    {
        $admin = $this->adminUser();
        $expense = FinanceTransaction::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($admin)->test(Income::class)->call('openAddEditModal', $expense->id));
        $this->assertRecordNotFound(fn () => Livewire::actingAs($admin)->test(Income::class)->call('delete', $expense->id));
        $this->assertNotSoftDeleted($expense);
    }

    public function test_transaction_id_is_locked(): void
    {
        $admin = $this->adminUser();
        $entry = FinanceTransaction::factory()->create();

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($admin)->test(Expenses::class)->set('transactionId', $entry->id);
    }

    public function test_list_filters_and_total(): void
    {
        $user = $this->userWithPermissions('view expenses');
        $today = BusinessDate::today();
        $rent = FinanceCategory::factory()->create(['name' => 'Test rent']);
        $power = FinanceCategory::factory()->create(['name' => 'Test power']);

        FinanceTransaction::factory()->create(['finance_category_id' => $rent->id, 'amount' => '50000.00', 'description' => 'December rent', 'occurred_on' => $today->format('Y-m-d')]);
        FinanceTransaction::factory()->create(['finance_category_id' => $power->id, 'amount' => '8000.25', 'description' => 'JPS bill', 'method' => 'card', 'occurred_on' => $today->format('Y-m-d')]);
        FinanceTransaction::factory()->create(['finance_category_id' => $power->id, 'amount' => '7000.00', 'description' => 'Old JPS bill', 'occurred_on' => $today->subMonthsNoOverflow(2)->format('Y-m-d')]);
        FinanceTransaction::factory()->create(['finance_category_id' => $rent->id, 'amount' => '999.00', 'description' => 'Deleted', 'occurred_on' => $today->format('Y-m-d')])->delete();
        FinanceTransaction::factory()->income()->create(['amount' => '1234.00', 'occurred_on' => $today->format('Y-m-d')]);

        Livewire::actingAs($user)->test(Expenses::class)
            ->assertViewHas('totalCents', 5800025)
            ->assertSee('December rent')->assertDontSee('Old JPS bill')->assertDontSee('Deleted')
            ->set('categoryFilter', (string) $power->id)
            ->assertViewHas('totalCents', 800025)
            ->set('categoryFilter', '')
            ->set('methodFilter', 'card')
            ->assertViewHas('totalCents', 800025)
            ->set('methodFilter', '')
            ->set('search', 'rent')
            ->assertViewHas('totalCents', 5000000)
            ->set('search', '')
            ->set('from', $today->subMonthsNoOverflow(3)->format('Y-m-d'))
            ->assertViewHas('totalCents', 6500025)
            ->set('from', $today->addDay()->format('Y-m-d'))
            ->assertSee('The start date is after the end date');
    }
}
