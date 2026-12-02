<?php

namespace Tests\Feature\TrainingGroups;

use App\Livewire\TrainingGroup\All;
use App\Models\Client;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Decisions C35: trainers also see current members of the active groups they lead. */
class GroupVisibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: TrainerProfile} */
    private function trainerUser(): array
    {
        $user = $this->userWithPermissions('view assigned clients');

        return [$user, TrainerProfile::factory()->create(['user_id' => $user->id])];
    }

    public function test_trainer_sees_members_of_groups_they_lead(): void
    {
        [$user, $profile] = $this->trainerUser();
        $led = TrainingGroup::factory()->create(['name' => 'Led Group']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $led->id, 'trainer_profile_id' => $profile->id]);
        $member = TrainingGroupMember::factory()->create(['training_group_id' => $led->id, 'client_id' => Client::factory()->create(['name' => 'Member Mo'])->id]);
        TrainingGroupMember::factory()->left()->create(['training_group_id' => $led->id, 'client_id' => Client::factory()->create(['name' => 'Left Lou'])->id]);
        TrainingGroupMember::factory()->create(['client_id' => Client::factory()->create(['name' => 'Elsewhere Eve'])->id]);

        $this->actingAs($user)->get('/clients')->assertOk()
            ->assertSee('Member Mo')->assertDontSee('Left Lou')->assertDontSee('Elsewhere Eve');
        $this->actingAs($user)->get("/clients/{$member->client_id}")->assertOk();

        $this->actingAs($user)->get('/training-groups')->assertOk()->assertSee('Led Group');
        $this->actingAs($user)->get("/training-groups/{$led->id}")->assertOk()->assertSee('Member Mo')->assertDontSee('Add a client');
    }

    public function test_no_access_through_ended_assignment_inactive_group_or_others_groups(): void
    {
        [$user, $profile] = $this->trainerUser();

        $ended = TrainingGroup::factory()->create(['name' => 'Ended Group']);
        TrainingGroupTrainer::factory()->ended()->create(['training_group_id' => $ended->id, 'trainer_profile_id' => $profile->id]);
        $endedMember = TrainingGroupMember::factory()->create(['training_group_id' => $ended->id]);

        $inactive = TrainingGroup::factory()->inactive()->create(['name' => 'Paused Group']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $inactive->id, 'trainer_profile_id' => $profile->id]);
        $inactiveMember = TrainingGroupMember::factory()->create(['training_group_id' => $inactive->id]);

        $other = TrainingGroup::factory()->create(['name' => 'Other Group']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $other->id]);

        foreach ([$endedMember, $inactiveMember] as $m) {
            $this->actingAs($user)->get("/clients/{$m->client_id}")->assertForbidden();
        }
        foreach ([$ended, $inactive, $other] as $g) {
            $this->actingAs($user)->get("/training-groups/{$g->id}")->assertForbidden();
        }

        Livewire::actingAs($user)->test(All::class)
            ->assertDontSee('Ended Group')->assertDontSee('Paused Group')->assertDontSee('Other Group')
            ->assertSee("You don't lead any active groups yet.");
    }

    public function test_trainer_cannot_manage_led_group(): void
    {
        [$user, $profile] = $this->trainerUser();
        $row = TrainingGroupTrainer::factory()->create(['trainer_profile_id' => $profile->id]);

        Livewire::actingAs($user)->test(\App\Livewire\TrainingGroup\Show::class, ['group' => $row->group])
            ->call('addMember', Client::factory()->create()->id)
            ->assertForbidden();
        Livewire::actingAs($user)->test(All::class)->call('openAddEditModal', $row->training_group_id)->assertForbidden();
    }

    public function test_individual_assignments_still_work_alongside_groups(): void
    {
        [$user, $profile] = $this->trainerUser();
        $individual = \App\Models\ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $profile->id]);

        $this->actingAs($user)->get("/clients/{$individual->client_id}")->assertOk();
    }
}
