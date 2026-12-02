<?php

namespace Tests\Feature\Trainers;

use App\Enums\ClientStatus;
use App\Livewire\Client\Trainers;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class TrainerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function assigner(): User
    {
        return $this->userWithPermissions('view clients', 'assign trainers');
    }

    public function test_assigner_assigns_several_trainers_to_one_client(): void
    {
        $user = $this->assigner();
        $client = Client::factory()->create();
        [$first, $second] = TrainerProfile::factory()->count(2)->create();
        $today = BusinessDate::today()->format('Y-m-d');

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $client])
            ->assertSet('assignStartedOn', $today)
            ->set('assignTrainerId', (string) $first->id)
            ->call('assign')
            ->assertHasNoErrors()
            ->set('assignTrainerId', (string) $second->id)
            ->set('assignStartedOn', '2026-11-01')
            ->call('assign')
            ->assertHasNoErrors()
            ->assertSee($first->user->name)
            ->assertSee($second->user->name);

        $this->assertSame(2, $client->trainerAssignments()->current()->count());
        $assignment = $client->trainerAssignments()->where('trainer_profile_id', $second->id)->firstOrFail();
        $this->assertSame('2026-11-01', $assignment->started_on->format('Y-m-d'));
        $this->assertSame($user->id, (int) $assignment->created_by);
    }

    public function test_same_trainer_cannot_be_assigned_twice_at_once(): void
    {
        $user = $this->assigner();
        $existing = ClientTrainerAssignment::factory()->create();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $existing->client])
            ->set('assignTrainerId', (string) $existing->trainer_profile_id)
            ->call('assign')
            ->assertHasErrors('assignTrainerId');

        $this->assertSame(1, ClientTrainerAssignment::count());
    }

    public function test_a_trainer_can_be_assigned_again_after_an_assignment_ended(): void
    {
        $user = $this->assigner();
        $ended = ClientTrainerAssignment::factory()->ended('2026-06-01')->create(['started_on' => '2026-01-01']);

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $ended->client])
            ->set('assignTrainerId', (string) $ended->trainer_profile_id)
            ->call('assign')
            ->assertHasNoErrors();

        $this->assertSame(2, ClientTrainerAssignment::count());
    }

    public function test_inactive_client_inactive_trainer_and_disabled_login_are_rejected(): void
    {
        $user = $this->assigner();
        $client = Client::factory()->create();
        $inactiveTrainer = TrainerProfile::factory()->inactive()->create();
        $disabledLogin = TrainerProfile::factory()->for(User::factory()->state(['is_active' => false]))->create();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $client])
            ->set('assignTrainerId', (string) $inactiveTrainer->id)
            ->call('assign')
            ->assertHasErrors('assignTrainerId')
            ->set('assignTrainerId', (string) $disabledLogin->id)
            ->call('assign')
            ->assertHasErrors('assignTrainerId');

        $inactiveClient = Client::factory()->create(['status' => ClientStatus::Inactive]);
        $trainer = TrainerProfile::factory()->create();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $inactiveClient])
            ->assertSee('Reactivate this client to assign a trainer.')
            ->set('assignTrainerId', (string) $trainer->id)
            ->call('assign')
            ->assertHasErrors('assignTrainerId');

        $this->assertSame(0, ClientTrainerAssignment::count());
    }

    public function test_start_date_is_validated(): void
    {
        $user = $this->assigner();
        $client = Client::factory()->create();
        $trainer = TrainerProfile::factory()->create();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $client])
            ->set('assignTrainerId', (string) $trainer->id)
            ->set('assignStartedOn', BusinessDate::today()->addDay()->format('Y-m-d'))
            ->call('assign')
            ->assertHasErrors(['assignStartedOn' => 'before_or_equal'])
            ->set('assignStartedOn', '1999-12-31')
            ->call('assign')
            ->assertHasErrors(['assignStartedOn' => 'after_or_equal'])
            ->set('assignStartedOn', 'yesterday')
            ->call('assign')
            ->assertHasErrors(['assignStartedOn' => 'date_format'])
            ->set('assignTrainerId', '')
            ->call('assign')
            ->assertHasErrors(['assignTrainerId' => 'required']);

        $this->assertSame(0, ClientTrainerAssignment::count());
    }

    public function test_ending_an_assignment_keeps_it_in_the_history(): void
    {
        $user = $this->assigner();
        $assignment = ClientTrainerAssignment::factory()->create(['started_on' => '2026-10-01']);

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $assignment->client])
            ->call('startEnding', $assignment->id)
            ->assertSet('endingId', $assignment->id)
            ->set('endOn', '2026-09-30')
            ->call('end')
            ->assertHasErrors(['endOn' => 'after_or_equal'])
            ->set('endOn', BusinessDate::today()->addDay()->format('Y-m-d'))
            ->call('end')
            ->assertHasErrors(['endOn' => 'before_or_equal'])
            ->set('endOn', '2026-11-15')
            ->set('endReason', ' Moved to group training ')
            ->call('end')
            ->assertHasNoErrors()
            ->assertSee('Past trainers (1)');

        $assignment->refresh();
        $this->assertSame('2026-11-15', $assignment->ended_on->format('Y-m-d'));
        $this->assertSame('Moved to group training', $assignment->end_reason);
        $this->assertSame($user->id, (int) $assignment->ended_by);
    }

    public function test_assignments_are_loaded_through_the_client(): void
    {
        $user = $this->assigner();
        $client = Client::factory()->create();
        $otherClients = ClientTrainerAssignment::factory()->create();
        $ended = ClientTrainerAssignment::factory()->ended()->create(['client_id' => $client->id]);

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)->test(Trainers::class, ['client' => $client])
            ->call('startEnding', $otherClients->id));
        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)->test(Trainers::class, ['client' => $client])
            ->call('startEnding', $ended->id));

        $this->assertTrue($otherClients->fresh()->isCurrent());
    }

    public function test_ending_id_is_locked(): void
    {
        $user = $this->assigner();
        $assignment = ClientTrainerAssignment::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $assignment->client])
            ->set('endingId', $assignment->id);
    }

    public function test_assigning_and_ending_need_assign_trainers(): void
    {
        $user = $this->userWithPermissions('view clients', 'view trainers', 'manage trainers');
        $assignment = ClientTrainerAssignment::factory()->create();
        $trainer = TrainerProfile::factory()->create();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $assignment->client])
            ->assertSee($assignment->trainer->user->name)
            ->assertDontSee('Assign a trainer')
            ->assertDontSee('End assignment')
            ->set('assignTrainerId', (string) $trainer->id)
            ->call('assign')
            ->assertForbidden();

        Livewire::actingAs($user)->test(Trainers::class, ['client' => $assignment->client])
            ->call('startEnding', $assignment->id)
            ->assertForbidden();


        $this->assertSame(1, ClientTrainerAssignment::count());
        $this->assertTrue($assignment->fresh()->isCurrent());
    }

    public function test_profile_page_shows_the_trainers_card(): void
    {
        $assignment = ClientTrainerAssignment::factory()->create();

        $this->actingAs($this->userWithPermissions('view clients'))
            ->get("/clients/{$assignment->client_id}")
            ->assertOk()
            ->assertSee('Trainers')
            ->assertSee($assignment->trainer->user->name);
    }
}
