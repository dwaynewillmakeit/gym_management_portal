<?php

namespace Tests\Feature\Finance;

use App\Enums\FinanceType;
use App\Livewire\Finance\Categories;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_categories_exist_after_migrating(): void
    {
        $this->assertTrue(FinanceCategory::ofType(FinanceType::Expense)->where('name', 'Rent')->exists());
        $this->assertTrue(FinanceCategory::ofType(FinanceType::Expense)->where('name', 'Trainer pay')->exists());
        $this->assertTrue(FinanceCategory::ofType(FinanceType::Income)->where('name', 'Product sales')->exists());
        $this->assertSame(0, FinanceCategory::where('is_active', false)->count());
    }

    public function test_page_requires_manage_finance_categories(): void
    {
        $this->actingAs($this->userWithPermissions('view expenses', 'add expenses'))->get('/finance/categories')->assertForbidden();
        $this->actingAs($this->userWithPermissions('manage finance categories'))->get('/finance/categories')
            ->assertOk()->assertSee('Rent');
    }

    public function test_manager_can_add_rename_and_deactivate(): void
    {
        $user = $this->userWithPermissions('manage finance categories');

        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', null, 'income')
            ->assertSet('form.type', 'income')
            ->set('form.name', '  Locker rental ')
            ->call('save')
            ->assertHasNoErrors();

        $category = FinanceCategory::where('name', 'Locker rental')->firstOrFail();
        $this->assertSame(FinanceType::Income, $category->type);
        $this->assertSame($user->id, (int) $category->created_by);

        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', $category->id)
            ->set('form.name', 'Locker rentals')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Locker rentals', $category->fresh()->name);

        Livewire::actingAs($user)->test(Categories::class)->call('setActive', $category->id, false);
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_names_are_unique_per_type(): void
    {
        $user = $this->userWithPermissions('manage finance categories');

        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', null, 'expense')
            ->set('form.name', 'Rent')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique']);

        // The same name is fine for the other type.
        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', null, 'income')
            ->set('form.name', 'Rent')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_type_cannot_change_once_used(): void
    {
        $user = $this->userWithPermissions('manage finance categories');
        $category = FinanceCategory::factory()->create();
        FinanceTransaction::factory()->create(['finance_category_id' => $category->id]);

        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', $category->id)
            ->assertViewHas('typeLocked', true)
            ->set('form.type', 'income')
            ->call('save')
            ->assertHasErrors(['form.type']);

        $this->assertSame(FinanceType::Expense, $category->fresh()->type);

        $unused = FinanceCategory::factory()->create();
        Livewire::actingAs($user)->test(Categories::class)
            ->call('openAddEditModal', $unused->id)
            ->set('form.type', 'income')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(FinanceType::Income, $unused->fresh()->type);
    }

    public function test_actions_are_forbidden_without_permission(): void
    {
        $user = $this->userWithPermissions('view expenses');
        $category = FinanceCategory::factory()->create();

        Livewire::actingAs($user)->test(Categories::class)->assertForbidden();

        $admin = $this->adminUser();
        $component = Livewire::actingAs($admin)->test(Categories::class);
        $this->actingAs($user);
        $component->call('setActive', $category->id, false)->assertForbidden();
        $this->assertTrue($category->fresh()->is_active);
    }
}
