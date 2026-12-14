<?php

namespace Tests\Feature\Clients;

use App\Livewire\Client\All;
use App\Livewire\Client\Create;
use App\Models\Client;
use App\Models\ClientNote;
use App\Models\Membership;
use App\Support\Navigation\Breadcrumbs;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Stitch redesign of the client screens and navbar (C89–C92, R59). */
class ClientScreensRedesignTest extends TestCase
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

    private function fillStepOne(Testable $c): Testable
    {
        foreach ([
            'name' => 'Jordan Campbell', 'start_date' => '2026-12-01', 'telephone' => '876-555-0100',
            'dob' => '1990-04-01', 'emergency_contact_number' => '876-555-0101', 'emergency_contact_name' => 'Contact Person',
            'street' => '1 Main Street', 'town' => 'May Pen', 'parish' => 'Clarendon',
        ] as $k => $v) {
            $c->set("form.{$k}", $v);
        }

        return $c;
    }

    private function fillStepThree(Testable $c): Testable
    {
        foreach (['is_on_diet_plan' => '0', 'body_type' => 'endomorph', 'workout_plan' => 'Strength', 'target_areas' => ['Arms']] as $k => $v) {
            $c->set("form.{$k}", $v);
        }

        return $c;
    }

    // ----- Navbar (C89) -----

    public function test_navbar_shows_the_breadcrumb_and_the_signed_in_users_name_and_role(): void
    {
        $user = $this->userWithPermissions('view clients');
        $user->update(['name' => 'Kerry-Ann Brown']);
        $client = Client::factory()->create(['name' => 'Shanice Reid']);

        $this->actingAs($user)->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('aria-label="breadcrumb"', false)
            ->assertSeeInOrder(['Client Management', 'View Clients', 'Shanice Reid'])
            ->assertSee('Kerry-Ann Brown')
            ->assertSee('Staff')
            ->assertSee('KB');
    }

    public function test_breadcrumb_links_only_to_pages_the_user_can_open(): void
    {
        $client = Client::factory()->create(['name' => 'Shanice Reid']);
        $route = app('router')->getRoutes()->getByName('clients.edit');
        $route = (clone $route)->bind(request()->create("/clients/{$client->id}/edit"));

        $viewer = $this->userWithPermissions('view clients', 'edit clients');
        $crumbs = Breadcrumbs::for($route, $viewer);
        $this->assertSame(['Client Management', 'View Clients', 'Shanice Reid', 'Edit'], array_column($crumbs, 'label'));
        $this->assertNull($crumbs[0]['url']); // a menu group is plain text
        $this->assertSame(url('/clients'), $crumbs[1]['url']);
        $this->assertSame(route('clients.show', ['client' => $client->id]), $crumbs[2]['url']);
        $this->assertNull($crumbs[3]['url']); // the current page

        // A page reached without the list permission keeps the trail, but not the list link.
        $editorOnly = $this->userWithPermissions('edit clients');
        $this->assertNull(Breadcrumbs::for($route, $editorOnly)[1]['url']);
    }

    public function test_breadcrumb_initials(): void
    {
        $this->assertSame('SR', Breadcrumbs::initials('Shanice Reid'));
        $this->assertSame('AB', Breadcrumbs::initials('Andre J Brown'));
        $this->assertSame('M', Breadcrumbs::initials('Madonna'));
        $this->assertSame('?', Breadcrumbs::initials('  '));
    }

    // ----- Add / Edit stepper (C91) -----

    public function test_next_checks_the_current_step_before_moving_on(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');
        $c = Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]);

        $c->call('next')->assertHasErrors(['form.name', 'form.telephone'])->assertSet('step', 1);
        $c->call('goToStep', 3)->assertSet('step', 1); // jumping ahead checks the steps in between

        $this->fillStepOne($c)->call('next')->assertHasNoErrors()->assertSet('step', 2)
            ->assertSee('Initial Measurements');
        $c->call('back')->assertSet('step', 1);
        $c->call('goToStep', 3)->assertSet('step', 3)->assertHasNoErrors();
    }

    public function test_measurement_errors_stop_next_on_step_two(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');
        $c = $this->fillStepOne(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]));

        $c->call('next')->assertSet('step', 2)
            ->set('form.measurements.weight', '1800')
            ->call('next')->assertHasErrors(['form.measurements.weight'])->assertSet('step', 2);
    }

    public function test_save_opens_the_first_step_with_an_error_and_a_valid_save_still_works(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');
        $c = Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]);
        $this->fillStepThree($c)->set('step', 3)
            ->call('save')->assertHasErrors(['form.name'])->assertSet('step', 1);

        $this->fillStepOne($c)->call('save')->assertHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('clients', ['name' => 'Jordan Campbell']);
    }

    public function test_editing_skips_the_measurements_step(): void
    {
        $user = $this->userWithPermissions('edit clients', 'view clients');
        $client = Client::factory()->create();
        $c = Livewire::actingAs($user)->test(Create::class, ['client' => $client]);

        $this->assertSame([1, 3], $c->instance()->steps());
        $c->call('next')->assertSet('step', 3)->assertDontSee('Initial Measurements');
        $c->call('goToStep', 2)->assertSet('step', 3); // not a step when editing
        $c->call('back')->assertSet('step', 1);
    }

    // ----- Clients list (C90) -----

    public function test_list_offers_sell_membership_to_clients_without_one_and_hides_add_without_permission(): void
    {
        $client = Client::factory()->create(['name' => 'No Membership Nadine']);

        Livewire::actingAs($this->userWithPermissions('view clients', 'view memberships', 'purchase memberships'))->test(All::class)
            ->assertSee('No Membership Nadine')
            ->assertSee(route('memberships.purchase', ['client' => $client->id]), false)
            ->assertDontSee(route('clients.create'), false);

        Livewire::actingAs($this->userWithPermissions('view clients', 'add clients'))->test(All::class)
            ->assertSee(route('clients.create'), false)
            ->assertDontSee(route('memberships.purchase', ['client' => $client->id]), false);
    }

    // ----- Profile tabs (C92) -----

    public function test_profile_shows_only_the_tabs_the_user_may_see(): void
    {
        $client = Client::factory()->create();
        ClientNote::factory()->create(['client_id' => $client->id, 'body' => 'Prefers morning sessions']);

        $this->actingAs($this->userWithPermissions('view clients'))->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee("show('overview')", false)
            ->assertSee("show('training')", false)
            ->assertDontSee("show('membership')", false)
            ->assertDontSee("show('notes')", false)
            ->assertDontSee('Prefers morning sessions');

        $this->actingAs($this->userWithPermissions('view clients', 'view client notes', 'view memberships'))
            ->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee("show('membership')", false)
            ->assertSee("show('notes')", false)
            ->assertSee('Latest Note')
            ->assertSee('Prefers morning sessions')
            ->assertSee('No membership on record.');
    }

    public function test_overview_days_left_counts_today_like_the_membership_tab(): void
    {
        $client = Client::factory()->create();
        $membership = Membership::factory()->period('2026-12-06', '2027-01-05')->create(['client_id' => $client->id]);
        $this->assertSame(27, $membership->remainingDays(), 'Dec 10 to Jan 05, today included.');

        $this->actingAs($this->userWithPermissions('view clients', 'view memberships'))
            ->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertSee('<strong>27</strong> days left', false)
            ->assertDontSee('<strong>26</strong> days left', false);

        Carbon::setTestNow('2027-01-05 15:00:00');
        $this->actingAs($this->userWithPermissions('view clients', 'view memberships'))
            ->get(route('clients.show', ['client' => $client->id]))
            ->assertSee('<strong>1</strong> day left', false);
    }
}
