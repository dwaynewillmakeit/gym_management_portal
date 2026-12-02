<?php

namespace Tests\Feature\Authorization;

use App\Livewire\Client\Create;
use App\Livewire\Client\Show;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

class ClientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function fillClientForm(Testable $component, string $email = 'new.client@example.test'): Testable
    {
        return $component
            ->set('form.name', 'New Client Name')
            ->set('form.email', $email)
            ->set('form.start_date', '2026-01-05')
            ->set('form.telephone', '876-555-0100')
            ->set('form.dob', '1990-04-01')
            ->set('form.emergency_contact_number', '876-555-0101')
            ->set('form.emergency_contact_name', 'Contact Person')
            ->set('form.street', '1 Main Street')
            ->set('form.town', 'May Pen')
            ->set('form.parish', 'Clarendon')
            ->set('form.is_on_diet_plan', '0')
            ->set('form.body_type', 'endomorph')
            ->set('form.measurements.bmi', '24')
            ->set('form.measurements.bone', '3')
            ->set('form.measurements.muscle', '40')
            ->set('form.measurements.body_fat', '20')
            ->set('form.measurements.water', '55')
            ->set('form.workout_plan', 'Strength')
            ->set('form.target_areas', ['Arms', 'Core']);
    }

    public function test_view_only_user_cannot_open_the_add_client_form(): void
    {
        $user = $this->userWithPermissions('view clients');

        Livewire::actingAs($user)->test(Create::class, ['client' => new Client()])->assertForbidden();
    }

    public function test_user_with_add_permission_creates_client_and_is_recorded_as_creator(): void
    {
        $user = $this->userWithPermissions('add clients');

        $this->fillClientForm(Livewire::actingAs($user)->test(Create::class, ['client' => new Client()]))
            ->call('save')
            ->assertHasNoErrors();

        $client = Client::where('email', 'new.client@example.test')->firstOrFail();
        $this->assertSame($user->id, (int) $client->created_by);
        $this->assertSame('Arms,Core', $client->target_areas);
        $this->assertSame('', $client->personal_training); // optional field left blank
    }

    public function test_add_permission_alone_does_not_allow_editing(): void
    {
        $user = $this->userWithPermissions('add clients');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Create::class, ['client' => $client])->assertForbidden();
    }

    public function test_editing_keeps_the_original_creator_and_records_the_editor(): void
    {
        $client = Client::factory()->create();
        $creatorId = (int) $client->created_by;
        $editor = $this->userWithPermissions('edit clients');

        Livewire::actingAs($editor)->test(Create::class, ['client' => $client])
            ->set('form.name', 'Renamed Client')
            ->call('save')
            ->assertHasNoErrors();

        $client->refresh();
        $this->assertSame('Renamed Client', $client->name);
        $this->assertSame($creatorId, (int) $client->created_by);
        $this->assertSame($editor->id, (int) $client->updated_by);
    }

    public function test_client_profile_requires_view_permission(): void
    {
        $user = $this->userWithPermissions('add clients');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])->assertForbidden();
    }

    public function test_edit_button_is_hidden_without_edit_permission(): void
    {
        $user = $this->userWithPermissions('view clients');
        $client = Client::factory()->create();

        $this->actingAs($user)->get('/clients')
            ->assertOk()
            ->assertDontSee(route('clients.edit', $client));
    }
}
