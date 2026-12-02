<?php

namespace Tests\Feature\Memberships;

use App\Livewire\Membership\Plans;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    private function fillValidPlan($component, array $overrides = [])
    {
        $values = array_merge([
            'form.name' => 'Monthly',
            'form.description' => 'Unlimited access',
            'form.duration_unit' => 'month',
            'form.duration_value' => '1',
            'form.price' => '5000',
            'form.expiry_warning_days' => '7',
            'form.is_active' => true,
        ], $overrides);

        foreach ($values as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    public function test_page_requires_view_membership_plans(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/memberships/plans')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view membership plans'))->get('/memberships/plans')->assertOk();
    }

    public function test_manager_can_create_a_plan(): void
    {
        $user = $this->userWithPermissions('view membership plans', 'manage membership plans');

        $this->fillValidPlan(Livewire::actingAs($user)->test(Plans::class)->call('openAddEditPlanModal'))
            ->call('savePlan')
            ->assertHasNoErrors();

        $plan = MembershipPlan::firstOrFail();
        $this->assertSame('Monthly', $plan->name);
        $this->assertSame('month', $plan->duration_unit);
        $this->assertSame('5000.00', $plan->price);
        $this->assertTrue($plan->is_active);
        $this->assertSame($user->id, (int) $plan->created_by);
    }

    public function test_viewer_cannot_create_edit_or_deactivate(): void
    {
        $user = $this->userWithPermissions('view membership plans');
        $plan = MembershipPlan::factory()->create();

        Livewire::actingAs($user)->test(Plans::class)->call('openAddEditPlanModal')->assertForbidden();

        $this->fillValidPlan(Livewire::actingAs($user)->test(Plans::class))
            ->call('savePlan')->assertForbidden();

        Livewire::actingAs($user)->test(Plans::class)
            ->call('setActive', $plan->id, false)->assertForbidden();

        $this->assertSame(1, MembershipPlan::count());
        $this->assertTrue($plan->fresh()->is_active);
    }

    public function test_invalid_durations_and_prices_are_rejected(): void
    {
        $user = $this->userWithPermissions('view membership plans', 'manage membership plans');

        foreach ([
            ['form.duration_unit' => 'year'],
            ['form.duration_value' => '0'],
            ['form.duration_value' => '-1'],
            ['form.price' => '0'],
            ['form.price' => '-50'],
            ['form.price' => '12.345'],
            ['form.price' => 'abc'],
            ['form.expiry_warning_days' => '-1'],
            ['form.name' => ''],
        ] as $override) {
            $field = array_key_first($override);
            $this->fillValidPlan(Livewire::actingAs($user)->test(Plans::class)->call('openAddEditPlanModal'), $override)
                ->call('savePlan')
                ->assertHasErrors([$field]);
        }

        $this->assertSame(0, MembershipPlan::count());
    }

    public function test_plan_names_are_unique(): void
    {
        $user = $this->userWithPermissions('view membership plans', 'manage membership plans');
        MembershipPlan::factory()->create(['name' => 'Monthly']);

        $this->fillValidPlan(Livewire::actingAs($user)->test(Plans::class)->call('openAddEditPlanModal'))
            ->call('savePlan')
            ->assertHasErrors(['form.name']);
    }

    public function test_editing_price_keeps_sold_memberships_unchanged(): void
    {
        $user = $this->userWithPermissions('view membership plans', 'manage membership plans');
        $plan = MembershipPlan::factory()->create(['name' => 'Monthly', 'price' => '5000.00']);
        $membership = Membership::factory()->forPlan($plan)->create();

        Livewire::actingAs($user)->test(Plans::class)
            ->call('openAddEditPlanModal', $plan->id)
            ->assertSet('form.name', 'Monthly')
            ->set('form.price', '6500.50')
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertSame('6500.50', $plan->fresh()->price);
        $this->assertSame('5000.00', $membership->fresh()->agreed_price);
        $this->assertSame('5000.00', $membership->fresh()->standard_price);
        $this->assertSame('Monthly', $membership->fresh()->plan_name);
    }

    public function test_deactivate_and_reactivate(): void
    {
        $user = $this->userWithPermissions('view membership plans', 'manage membership plans');
        $plan = MembershipPlan::factory()->create();
        $membership = Membership::factory()->forPlan($plan)->create();

        Livewire::actingAs($user)->test(Plans::class)->call('setActive', $plan->id, false);
        $this->assertFalse($plan->fresh()->is_active);
        $this->assertNull($membership->fresh()->cancelled_at, 'Existing memberships stay valid.');

        Livewire::actingAs($user)->test(Plans::class)
            ->set('statusFilter', 'inactive')
            ->assertSee($plan->name)
            ->assertSee('Inactive');

        Livewire::actingAs($user)->test(Plans::class)->call('setActive', $plan->id, true);
        $this->assertTrue($plan->fresh()->is_active);
    }

    public function test_search_and_status_filter(): void
    {
        $user = $this->userWithPermissions('view membership plans');
        MembershipPlan::factory()->create(['name' => 'Gold Monthly']);
        MembershipPlan::factory()->inactive()->create(['name' => 'Old Weekly']);

        Livewire::actingAs($user)->test(Plans::class)
            ->set('search', 'Gold')->assertSee('Gold Monthly')->assertDontSee('Old Weekly');

        Livewire::actingAs($user)->test(Plans::class)
            ->set('statusFilter', 'active')->assertSee('Gold Monthly')->assertDontSee('Old Weekly');
    }

    public function test_plans_with_memberships_cannot_be_deleted_at_database_level(): void
    {
        $plan = MembershipPlan::factory()->create();
        Membership::factory()->forPlan($plan)->create();

        $this->expectException(\Illuminate\Database\QueryException::class);
        $plan->delete();
    }
}
