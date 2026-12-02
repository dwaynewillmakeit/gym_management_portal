<?php

namespace Tests\Feature\Trainers;

use App\Livewire\Client\All;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Decisions C32: trainers with only "view assigned clients" see only their current clients. */
class TrainerVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: TrainerProfile} */
    private function trainerUser(): array
    {
        $user = $this->userWithPermissions('view assigned clients');

        return [$user, TrainerProfile::factory()->create(['user_id' => $user->id])];
    }

    public function test_trainer_list_shows_only_current_assigned_clients(): void
    {
        [$user, $profile] = $this->trainerUser();
        $mine = Client::factory()->create(['name' => 'Mine Maria']);
        $ended = Client::factory()->create(['name' => 'Ended Eddie']);
        $other = Client::factory()->create(['name' => 'Other Olive']);
        ClientTrainerAssignment::factory()->create(['client_id' => $mine->id, 'trainer_profile_id' => $profile->id]);
        ClientTrainerAssignment::factory()->ended()->create(['client_id' => $ended->id, 'trainer_profile_id' => $profile->id]);
        ClientTrainerAssignment::factory()->create(['client_id' => $other->id]);

        $this->actingAs($user)->get('/clients')
            ->assertOk()
            ->assertSee('Mine Maria')
            ->assertDontSee('Ended Eddie')
            ->assertDontSee('Other Olive')
            ->assertSee('Showing the clients currently assigned to you or in the groups you lead.');
    }

    public function test_trainer_with_no_clients_sees_an_empty_list(): void
    {
        [$user] = $this->trainerUser();
        Client::factory()->create(['name' => 'Someone Else']);

        Livewire::actingAs($user)->test(All::class)
            ->assertDontSee('Someone Else')
            ->assertSee('No clients are assigned to you yet.');
    }

    public function test_trainer_opens_assigned_profile_but_not_others(): void
    {
        [$user, $profile] = $this->trainerUser();
        $mine = ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $profile->id]);
        $ended = ClientTrainerAssignment::factory()->ended()->create(['trainer_profile_id' => $profile->id]);
        $other = Client::factory()->create();

        $this->actingAs($user)->get("/clients/{$mine->client_id}")->assertOk()->assertSee($mine->client->name);
        $this->actingAs($user)->get("/clients/{$ended->client_id}")->assertForbidden();
        $this->actingAs($user)->get("/clients/{$other->id}")->assertForbidden();
        $this->actingAs($user)->get("/clients/{$mine->client_id}/edit")->assertForbidden();
    }

    public function test_trainer_without_the_permission_sees_nothing(): void
    {
        $user = $this->userWithPermissions();
        $profile = TrainerProfile::factory()->create(['user_id' => $user->id]);
        $mine = ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $profile->id]);

        $this->actingAs($user)->get('/clients')->assertForbidden();
        $this->actingAs($user)->get("/clients/{$mine->client_id}")->assertForbidden();
    }

    public function test_view_clients_still_sees_everyone_and_can_filter_by_trainer(): void
    {
        $user = $this->userWithPermissions('view clients', 'view trainers');
        $a = ClientTrainerAssignment::factory()->create();
        $b = ClientTrainerAssignment::factory()->create();
        $none = Client::factory()->create(['name' => 'Unassigned Una']);

        Livewire::actingAs($user)->test(All::class)
            ->assertSee($a->client->name)->assertSee($b->client->name)->assertSee('Unassigned Una')
            ->assertSee($a->trainer->user->name)
            ->set('trainerFilter', (string) $a->trainer_profile_id)
            ->assertSee($a->client->name)->assertDontSee($b->client->name)->assertDontSee('Unassigned Una');
    }

    public function test_trainer_filter_is_ignored_without_view_trainers(): void
    {
        $user = $this->userWithPermissions('view clients');
        $a = ClientTrainerAssignment::factory()->create();
        $b = ClientTrainerAssignment::factory()->create();

        Livewire::actingAs($user)->withQueryParams(['trainer' => (string) $a->trainer_profile_id])->test(All::class)
            ->assertSee($a->client->name)
            ->assertSee($b->client->name)
            ->assertDontSee($a->trainer->user->name);
    }
}
