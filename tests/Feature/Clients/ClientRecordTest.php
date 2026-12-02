<?php

namespace Tests\Feature\Clients;

use App\Actions\Memberships\PurchaseMembership;
use App\Enums\ClientStatus;
use App\Livewire\Client\All;
use App\Livewire\Client\Create;
use App\Livewire\Client\Show;
use App\Livewire\Membership\Purchase;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ClientRecordTest extends TestCase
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

    private function fill(Testable $c, array $overrides = []): Testable
    {
        $fields = $overrides + [
            'name' => 'Jordan Campbell', 'email' => '', 'start_date' => '2026-12-01', 'telephone' => '876-555-0100',
            'dob' => '1990-04-01', 'emergency_contact_number' => '876-555-0101', 'emergency_contact_name' => 'Contact Person',
            'street' => '1 Main Street', 'town' => 'May Pen', 'parish' => 'Clarendon', 'is_on_diet_plan' => '0',
            'body_type' => 'endomorph', 'workout_plan' => 'Strength', 'target_areas' => ['Arms'],
        ];
        foreach ($fields as $k => $v) {
            $c->set("form.{$k}", $v);
        }

        return $c;
    }

    // ----- Email -----

    public function test_client_can_be_saved_without_email_and_duplicates_are_still_rejected(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');

        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]))
            ->call('save')->assertHasNoErrors();
        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]), ['name' => 'Second NoEmail'])
            ->call('save')->assertHasNoErrors();
        $this->assertSame(2, Client::whereNull('email')->count(), 'Several clients may have no email.');

        Client::factory()->create(['email' => 'taken@example.test']);
        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]), ['email' => 'taken@example.test'])
            ->call('save')->assertHasErrors(['form.email']);
    }

    // ----- Initial assessment from the client form -----

    public function test_new_client_measurements_become_the_initial_assessment(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');

        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]))
            ->set('form.measurements.weight', '182.5')
            ->set('form.measurements.body_fat', '24')
            ->call('save')->assertHasNoErrors();

        $client = Client::firstOrFail();
        $this->assertNull($client->bmi, 'Legacy columns are no longer written.');
        $a = $client->bodyAssessments()->firstOrFail();
        $this->assertTrue($a->is_initial);
        $this->assertSame('2026-12-01', $a->assessed_on->format('Y-m-d'));
        $this->assertSame(['182.50', '24.00', null], [$a->weight, $a->body_fat, $a->bmi]);
        $this->assertSame($user->id, (int) $a->created_by);
    }

    public function test_no_measurements_means_no_assessment_and_bad_values_are_rejected(): void
    {
        $user = $this->userWithPermissions('add clients', 'view clients');

        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]))
            ->call('save')->assertHasNoErrors();
        $this->assertSame(0, BodyAssessment::count());

        $this->fill(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]), ['name' => 'Typo Person'])
            ->set('form.measurements.weight', '1800')
            ->set('form.measurements.waist', 'abc')
            ->call('save')->assertHasErrors(['form.measurements.weight', 'form.measurements.waist']);
        $this->assertSame(1, Client::count(), 'Nothing saved when a measurement is invalid.');
    }

    public function test_editing_a_client_does_not_touch_assessments(): void
    {
        $user = $this->userWithPermissions('edit clients', 'view clients');
        $client = Client::factory()->create();
        BodyAssessment::factory()->initial()->create(['client_id' => $client->id, 'weight' => '150.00']);

        Livewire::actingAs($user)->test(Create::class, ['client' => $client])
            ->set('form.name', 'Renamed Person')
            ->set('form.measurements.weight', '999') // not part of the edit form: ignored
            ->call('save')->assertHasNoErrors();

        $this->assertSame(1, BodyAssessment::count());
        $this->assertSame('150.00', BodyAssessment::first()->weight);
    }

    // ----- Status -----

    public function test_staff_with_edit_permission_can_deactivate_and_reactivate(): void
    {
        $user = $this->userWithPermissions('view clients', 'edit clients');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])
            ->set('inactiveReason', 'Moved overseas')
            ->call('deactivate')->assertHasNoErrors();

        $client->refresh();
        $this->assertSame(ClientStatus::Inactive, $client->status);
        $this->assertSame('Moved overseas', $client->inactive_reason);
        $this->assertSame($user->id, (int) $client->status_changed_by);
        $this->assertNotNull($client->status_changed_at);

        $this->actingAs($user)->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()->assertSee('Inactive since')->assertSee('Moved overseas')->assertSee('Reactivate')
            ->assertDontSee('Renew Membership')->assertDontSee('Purchase Membership');

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])->call('reactivate');
        $client->refresh();
        $this->assertSame(ClientStatus::Active, $client->status);
        $this->assertNull($client->inactive_reason);
    }

    public function test_status_change_requires_edit_permission(): void
    {
        $client = Client::factory()->create();
        $viewer = $this->userWithPermissions('view clients');

        Livewire::actingAs($viewer)->test(Show::class, ['client' => $client])->call('deactivate')->assertForbidden();
        $this->assertTrue($client->fresh()->isActive());

        $inactive = Client::factory()->inactive()->create();
        Livewire::actingAs($viewer)->test(Show::class, ['client' => $inactive])->call('reactivate')->assertForbidden();
        $this->assertFalse($inactive->fresh()->isActive());

        $this->actingAs($viewer)->get(route('clients.show', ['client' => $client->id]))->assertDontSee('Mark as inactive');
    }

    public function test_client_list_hides_inactive_clients_by_default(): void
    {
        $user = $this->userWithPermissions('view clients');
        Client::factory()->create(['name' => 'Still Coming']);
        Client::factory()->inactive()->create(['name' => 'Long Gone']);

        Livewire::actingAs($user)->test(All::class)->assertSee('Still Coming')->assertDontSee('Long Gone');
        Livewire::actingAs($user)->test(All::class)->set('clientStatus', 'inactive')
            ->assertDontSee('Still Coming')->assertSee('Long Gone');
        Livewire::actingAs($user)->test(All::class)->set('clientStatus', 'all')
            ->assertSee('Still Coming')->assertSee('Long Gone');
        Livewire::actingAs($user)->test(All::class)->set('clientName', 'nobody')->assertSee('No clients match your filters.');
    }

    // ----- Membership guard (R18) -----

    public function test_memberships_cannot_be_sold_to_inactive_clients(): void
    {
        $admin = $this->adminUser();
        $plan = MembershipPlan::factory()->create(['price' => '5000.00']);
        $client = Client::factory()->inactive()->create(['name' => 'Inactive Ivy']);

        try {
            app(PurchaseMembership::class)->handle($admin, $client, $plan->id, [
                'start_date' => '2026-12-10', 'end_date' => '2027-01-09', 'amount_received' => '5000',
                'date_paid' => '2026-12-10', 'method' => 'cash', 'idempotency_key' => 'test-key-inactive',
            ]);
            $this->fail('Expected the sale to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('form.client', $e->errors());
        }
        $this->assertSame(0, Membership::count());

        // Not offered in the purchase screen's client search, and can't be selected by id.
        Livewire::actingAs($admin)->test(Purchase::class)
            ->set('clientSearch', 'Inactive')->assertDontSee('Inactive Ivy')
            ->call('selectClient', $client->id)->assertSet('clientId', null);
    }
}
