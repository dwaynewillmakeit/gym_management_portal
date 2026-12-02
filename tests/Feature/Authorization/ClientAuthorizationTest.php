<?php

namespace Tests\Feature\Authorization;

use App\Http\Livewire\Client\Create;
use App\Http\Livewire\Client\Show;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Testing\TestableLivewire;
use Tests\TestCase;

class ClientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function fillClientForm(TestableLivewire $component, string $email = 'new.client@example.test'): TestableLivewire
    {
        return $component
            ->set('client.name', 'New Client Name')
            ->set('client.email', $email)
            ->set('client.start_date', '2026-01-05')
            ->set('client.telephone', '876-555-0100')
            ->set('client.dob', '1990-04-01')
            ->set('client.emergency_contact_number', '876-555-0101')
            ->set('client.emergency_contact_name', 'Contact Person')
            ->set('client.street', '1 Main Street')
            ->set('client.town', 'May Pen')
            ->set('client.parish', 'Clarendon')
            ->set('client.is_on_diet_plan', '0')
            ->set('client.body_type', 'endomorph')
            ->set('client.bmi', '24')
            ->set('client.bone', '3')
            ->set('client.muscle', '40')
            ->set('client.fat', '20')
            ->set('client.water', '55')
            ->set('client.workout_plan', 'Strength')
            ->set('targetAreas', ['Arms', 'Core']);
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
            ->set('client.name', 'Renamed Client')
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
