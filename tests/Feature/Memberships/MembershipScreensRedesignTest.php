<?php

namespace Tests\Feature\Memberships;

use App\Livewire\Membership\All;
use App\Livewire\Membership\Plans;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Memberships list, detail, plans, purchase and renew redesign (Stitch part 7, C103, R65). */
class MembershipScreensRedesignTest extends TestCase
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

    public function test_membership_pills_follow_permissions(): void
    {
        Membership::factory()->count(2)->period('2026-12-01', '2026-12-31')->create();

        // Plans alone: one page, so no pills.
        $this->actingAs($this->userWithPermissions('view membership plans'))->get('/memberships/plans')->assertOk()
            ->assertDontSee('Membership sections');

        $this->actingAs($this->userWithPermissions('view memberships', 'view membership plans'))->get('/memberships')->assertOk()
            ->assertSee('Membership sections')
            ->assertSee('active" href="' . route('memberships.all') . '"', false)
            ->assertSee('All (2)')
            ->assertSee(route('memberships.plans'), false);

        $this->actingAs($this->userWithPermissions('view memberships'))->get('/memberships/overview')->assertOk()
            ->assertSee('active" href="' . route('memberships.overview') . '"', false)
            ->assertDontSee(route('memberships.plans'), false);
    }

    public function test_all_memberships_cards_and_renew_permission(): void
    {
        $plan = MembershipPlan::factory()->create(['name' => 'Zeta Monthly', 'price' => '8000.00']);
        $client = Client::factory()->create(['name' => 'Expiring Eve']);
        Membership::factory()->forPlan($plan)->period('2026-11-15', '2026-12-14')->create(['client_id' => $client->id, 'agreed_price' => '8000.00']);
        $renewUrl = route('memberships.renew', ['client' => $client->id]);

        Livewire::actingAs($this->userWithPermissions('view memberships'))->test(All::class)
            ->assertSee('1 membership')
            ->assertSee('Zeta Monthly · $8,000.00')
            ->assertSee('Expiring soon')
            ->assertSee('Sort and dates')
            ->assertDontSee($renewUrl, false)
            ->set('search', 'nobody')
            ->assertSee('match your filters')
            ->assertSee('No memberships match your filters.');

        Livewire::actingAs($this->userWithPermissions('view memberships', 'renew memberships'))->test(All::class)
            ->assertSee($renewUrl, false);
    }

    public function test_plans_cards_and_manage_actions(): void
    {
        $plan = MembershipPlan::factory()->create(['name' => 'Aaa Test Plan', 'description' => 'Test access']);
        Membership::factory()->count(3)->forPlan($plan)->period('2026-12-01', '2026-12-31')->create();

        Livewire::actingAs($this->userWithPermissions('view membership plans'))->test(Plans::class)
            ->assertSee('Aaa Test Plan')->assertSee('Test access')
            ->assertSee('3 sold')
            ->assertDontSee('Deactivate');

        Livewire::actingAs($this->userWithPermissions('view membership plans', 'manage membership plans'))->test(Plans::class)
            ->assertSee('Add Plan')
            ->assertSee('Deactivate');
    }

    public function test_detail_purchase_and_renew_headers(): void
    {
        $client = Client::factory()->create(['name' => 'Renew Rita']);
        Membership::factory()->period('2026-10-01', '2026-10-31')->create(['client_id' => $client->id]);
        $current = Membership::factory()->period('2026-11-15', '2026-12-14')->create(['client_id' => $client->id]);
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('memberships.show', ['membership' => $current->id]))->assertOk()
            ->assertSee('Back to all memberships')
            ->assertSee('history-card-' . $current->id, false)
            ->assertSee('Cancel membership');

        $this->actingAs($admin)->get('/memberships/purchase')->assertOk()
            ->assertSee('href="' . route('memberships.all') . '" class="btn btn-icon', false)
            ->assertSee('Sell Membership')->assertDontSee('Purchase Membership')
            ->assertSee('The receipt PDF is on the membership page after you confirm.')
            ->assertDontSee('will be added in a later release');

        $this->actingAs($admin)->get(route('memberships.renew', ['client' => $client->id]))->assertOk()
            ->assertSee('href="' . route('clients.show', ['client' => $client->id]) . '" class="btn btn-icon', false)
            ->assertSee('Previous: ');
    }
}
