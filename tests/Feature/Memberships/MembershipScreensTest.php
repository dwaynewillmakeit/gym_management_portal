<?php

namespace Tests\Feature\Memberships;

use App\Livewire\Client\All as ClientList;
use App\Livewire\Membership\All;
use App\Livewire\Membership\Overview;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipScreensTest extends TestCase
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

    private function client(string $name, array $periods, bool $cancelLast = false): Client
    {
        $client = Client::factory()->create(['name' => $name]);
        foreach ($periods as $i => [$start, $end]) {
            $f = Membership::factory()->period($start, $end);
            if ($cancelLast && $i === array_key_last($periods)) {
                $f = $f->cancelled();
            }
            $f->create(['client_id' => $client->id]);
        }

        return $client;
    }

    // ----- Listing -----

    public function test_listing_requires_permission(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/memberships')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view memberships'))->get('/memberships')->assertOk();
    }

    public function test_listing_filters_match_status_rules(): void
    {
        $user = $this->userWithPermissions('view memberships');
        $this->client('Active Ann', [['2026-12-01', '2026-12-31']]);
        $this->client('Expiring Eve', [['2026-11-15', '2026-12-14']]);
        $this->client('Upcoming Uma', [['2026-12-20', '2027-01-19']]);
        $this->client('Expired Ed', [['2026-10-01', '2026-10-31']]);
        $this->client('Cancelled Cal', [['2026-12-01', '2026-12-31']], cancelLast: true);

        $expect = [
            'active' => ['Active Ann', 'Expiring Eve'],
            'expiring' => ['Expiring Eve'],
            'upcoming' => ['Upcoming Uma'],
            'expired' => ['Expired Ed'],
            'cancelled' => ['Cancelled Cal'],
        ];
        $all = ['Active Ann', 'Expiring Eve', 'Upcoming Uma', 'Expired Ed', 'Cancelled Cal'];

        foreach ($expect as $status => $names) {
            $c = Livewire::actingAs($user)->test(All::class)->set('status', $status);
            foreach ($all as $name) {
                in_array($name, $names, true) ? $c->assertSee($name) : $c->assertDontSee($name);
            }
        }
    }

    public function test_listing_search_plan_and_date_filters(): void
    {
        $user = $this->userWithPermissions('view memberships');
        $gold = MembershipPlan::factory()->create(['name' => 'Gold']);
        $a = Client::factory()->create(['name' => 'Search Target', 'telephone' => '876-555-0101']);
        Membership::factory()->forPlan($gold)->period('2026-12-01', '2026-12-31')->create(['client_id' => $a->id]);
        $b = Client::factory()->create(['name' => 'Other Person']);
        Membership::factory()->period('2026-06-01', '2026-06-30')->create(['client_id' => $b->id, 'plan_name' => 'Legacy payment (plan unknown)']);

        Livewire::actingAs($user)->test(All::class)->set('search', '555-0101')->assertSee('Search Target')->assertDontSee('Other Person');
        Livewire::actingAs($user)->test(All::class)->set('plan', (string) $gold->id)->assertSee('Search Target')->assertDontSee('Other Person');
        Livewire::actingAs($user)->test(All::class)->set('plan', 'legacy')->assertDontSee('Search Target')->assertSee('Other Person');
        Livewire::actingAs($user)->test(All::class)->set('startFrom', '2026-11-01')->assertSee('Search Target')->assertDontSee('Other Person');
        Livewire::actingAs($user)->test(All::class)->set('endTo', '2026-07-01')->assertDontSee('Search Target')->assertSee('Other Person');
        Livewire::actingAs($user)->test(All::class)->set('search', 'nobody-matches')->assertSee('No memberships match your filters.')
            ->call('clearFilters')->assertSet('search', '')->assertSee('Search Target');
    }

    public function test_listing_paginates(): void
    {
        $user = $this->userWithPermissions('view memberships');
        Membership::factory()->count(17)->create();

        Livewire::actingAs($user)->test(All::class)
            ->assertViewHas('memberships', fn ($p) => $p->count() === 15 && $p->total() === 17);
    }

    public function test_details_page_shows_snapshot_and_hides_payment_without_permission(): void
    {
        $m = Membership::factory()->create(['plan_name' => 'Gold Monthly', 'agreed_price' => '4321.00']);
        PaymentRecord::factory()->create(['client_id' => $m->client_id, 'membership_id' => $m->id, 'amount' => '4321.00', 'reference' => 'REF-778']);

        $this->actingAs($this->userWithPermissions('view memberships'))
            ->get(route('memberships.show', ['membership' => $m->id]))
            ->assertOk()->assertSee('Gold Monthly')->assertSee('$4,321.00')
            ->assertDontSee('REF-778')->assertSee('permission to view payment records')
            ->assertDontSee('Cancel membership');

        $this->actingAs($this->userWithPermissions('view memberships', 'view payment records', 'cancel memberships'))
            ->get(route('memberships.show', ['membership' => $m->id]))
            ->assertOk()->assertSee('REF-778')->assertSee('Cancel membership')
            ->assertDontSee('$43.21'); // payment amount is shown as $4,321.00, not read as cents

        $this->actingAs($this->userWithPermissions('view clients'))
            ->get(route('memberships.show', ['membership' => $m->id]))->assertForbidden();
    }

    // ----- Client integration -----

    public function test_client_list_shows_status_and_filters(): void
    {
        $user = $this->userWithPermissions('view clients', 'view memberships');
        $this->client('Renewed Rita', [['2026-01-01', '2026-01-31'], ['2026-12-01', '2026-12-31']]);
        $this->client('Never Ned', []);
        $this->client('Gone Gina', [['2026-01-01', '2026-01-31']]);

        Livewire::actingAs($user)->test(ClientList::class)
            ->assertSee('Renewed Rita')->assertSee('Active')->assertSee('No membership')->assertSee('Dec 31, 2026');

        Livewire::actingAs($user)->test(ClientList::class)->set('membershipStatus', 'active')
            ->assertSee('Renewed Rita')->assertDontSee('Never Ned')->assertDontSee('Gone Gina');
        Livewire::actingAs($user)->test(ClientList::class)->set('membershipStatus', 'none')
            ->assertSee('Never Ned')->assertDontSee('Renewed Rita');
        Livewire::actingAs($user)->test(ClientList::class)->set('membershipStatus', 'expired')
            ->assertSee('Gone Gina')->assertDontSee('Renewed Rita');
    }

    public function test_client_list_hides_membership_columns_without_permission(): void
    {
        $this->client('Hidden Hal', [['2026-12-01', '2026-12-31']]);

        Livewire::actingAs($this->userWithPermissions('view clients'))->test(ClientList::class)
            ->assertSee('Hidden Hal')->assertDontSee('No membership')->assertDontSee('All membership statuses');
    }

    public function test_client_list_membership_query_count_is_constant(): void
    {
        $user = $this->userWithPermissions('view clients', 'view memberships');
        foreach (range(1, 8) as $i) {
            $this->client("Client {$i}", [['2026-01-01', '2026-01-31'], ['2026-12-01', '2026-12-31']]);
        }

        \DB::enableQueryLog();
        Livewire::actingAs($user)->test(ClientList::class);
        $membershipQueries = collect(\DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "memberships"'))->count();
        \DB::disableQueryLog();

        $this->assertSame(1, $membershipQueries, 'Memberships are eager loaded in one query.');
    }

    public function test_client_profile_shows_membership_summary(): void
    {
        $user = $this->userWithPermissions('view clients', 'view memberships', 'renew memberships');
        $client = $this->client('Profile Pat', [['2026-01-01', '2026-01-31'], ['2026-12-01', '2026-12-31'], ['2027-01-01', '2027-01-31']]);

        $this->actingAs($user)->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('Current plan')
            ->assertSee('Dec 31, 2026')
            ->assertSee('Next:')
            ->assertSee('Renew Membership');

        $empty = Client::factory()->create();
        $this->actingAs($this->userWithPermissions('view clients', 'view memberships', 'purchase memberships'))
            ->get(route('clients.show', ['client' => $empty->id]))
            ->assertOk()->assertSee('This client has no membership yet.')->assertSee('Purchase Membership');
    }

    // ----- Overview -----

    public function test_overview_metrics_count_clients_once(): void
    {
        $user = $this->userWithPermissions('view memberships');
        // Active, with old history and a booked renewal: counted once as active.
        $this->client('A', [['2026-01-01', '2026-01-31'], ['2026-12-01', '2026-12-31'], ['2027-01-01', '2027-01-31']]);
        $this->client('B', [['2026-11-15', '2026-12-14']]);              // expiring
        $this->client('C', [['2026-12-20', '2027-01-19']]);              // upcoming
        $this->client('D', [['2026-10-01', '2026-10-31']]);              // expired
        $this->client('E', [['2026-12-01', '2026-12-31']], cancelLast: true); // only cancelled: none

        Livewire::actingAs($user)->test(Overview::class)
            ->assertViewHas('metrics', fn ($m) => $m['active'] === 2 && $m['expiring'] === 1 && $m['upcoming'] === 1 && $m['expired'] === 1);
    }

    public function test_overview_purchase_and_renewal_counts_use_this_month(): void
    {
        $user = $this->userWithPermissions('view memberships');
        Membership::factory()->create(['source' => 'purchase']);
        Membership::factory()->create(['source' => 'purchase', 'created_at' => '2026-11-30 12:00:00']);
        Membership::factory()->cancelled()->create(['source' => 'purchase']);
        Membership::factory()->create(['source' => 'renewal']);
        Membership::factory()->create(['source' => 'legacy']);
        // 03:00 UTC Dec 1 = 22:00 Nov 30 in Jamaica: belongs to November.
        Membership::factory()->create(['source' => 'renewal', 'created_at' => '2026-12-01 03:00:00']);

        Livewire::actingAs($user)->test(Overview::class)
            ->assertViewHas('metrics', fn ($m) => $m['purchases'] === 1 && $m['renewals'] === 1);
    }

    public function test_overview_income_is_permission_restricted(): void
    {
        $m = Membership::factory()->create(['agreed_price' => '7654.00']);
        PaymentRecord::factory()->create(['client_id' => $m->client_id, 'membership_id' => $m->id, 'amount' => '7654.00', 'date_paid' => '2026-12-05']);

        Livewire::actingAs($this->userWithPermissions('view memberships'))->test(Overview::class)
            ->assertViewHas('income', null)->assertDontSee('7,654.00');

        Livewire::actingAs($this->userWithPermissions('view memberships', 'view payment records'))->test(Overview::class)
            ->assertSee('$7,654.00');
    }

    // ----- Navigation -----

    public function test_membership_menu_is_permission_aware(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/clients')
            ->assertOk()->assertDontSee('All Memberships')->assertDontSee('Membership Plans');

        $this->actingAs($this->userWithPermissions('view clients', 'view memberships'))->get('/clients')
            ->assertOk()->assertSee('All Memberships')->assertSee('Overview')->assertDontSee('Membership Plans');

        $this->actingAs($this->adminUser())->get('/memberships/plans')
            ->assertOk()->assertSee('All Memberships')->assertSee('Membership Plans');
    }
}
