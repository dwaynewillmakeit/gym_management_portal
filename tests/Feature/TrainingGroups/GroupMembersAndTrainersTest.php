<?php

namespace Tests\Feature\TrainingGroups;

use App\Actions\Trainers\DeactivateTrainer;
use App\Enums\ClientStatus;
use App\Livewire\Trainer\All as TrainerList;
use App\Livewire\TrainingGroup\Show;
use App\Models\Client;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class GroupMembersAndTrainersTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return $this->userWithPermissions('view training groups', 'manage training groups');
    }

    public function test_search_and_add_members_to_several_groups(): void
    {
        $user = $this->manager();
        [$a, $b] = TrainingGroup::factory()->count(2)->create();
        $client = Client::factory()->create(['name' => 'Zara Zed']);
        Client::factory()->create(['name' => 'Zane Gone', 'status' => ClientStatus::Inactive]);

        Livewire::actingAs($user)->test(Show::class, ['group' => $a])
            ->set('memberSearch', 'Za')
            ->assertSee('Zara Zed')
            ->assertDontSee('Zane Gone')
            ->set('memberJoinedOn', '2026-11-20')
            ->call('addMember', $client->id)
            ->assertHasNoErrors()
            ->assertSet('memberSearch', '');

        Livewire::actingAs($user)->test(Show::class, ['group' => $b])
            ->call('addMember', $client->id)
            ->assertHasNoErrors();

        $this->assertSame(2, $client->groupMemberships()->current()->count());
        $row = $a->members()->firstOrFail();
        $this->assertSame('2026-11-20', $row->joined_on->format('Y-m-d'));
        $this->assertSame($user->id, (int) $row->created_by);
    }

    public function test_duplicates_capacity_inactive_client_and_group_are_rejected(): void
    {
        $user = $this->manager();
        $group = TrainingGroup::factory()->create(['capacity' => 2]);
        $existing = TrainingGroupMember::factory()->create(['training_group_id' => $group->id]);
        $inactive = Client::factory()->create(['status' => ClientStatus::Inactive]);

        Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->call('addMember', $existing->client_id)
            ->assertHasErrors('memberSearch')
            ->call('addMember', $inactive->id)
            ->assertHasErrors('memberSearch')
            ->call('addMember', Client::factory()->create()->id)
            ->assertHasNoErrors()
            ->call('addMember', Client::factory()->create()->id)
            ->assertHasErrors('memberSearch')
            ->assertSee('This group is full');

        $this->assertSame(2, $group->currentMembers()->count());

        $closed = TrainingGroup::factory()->inactive()->create();
        Livewire::actingAs($user)->test(Show::class, ['group' => $closed])
            ->call('addMember', Client::factory()->create()->id)
            ->assertHasErrors('memberSearch');
        $this->assertSame(0, $closed->members()->count());
    }

    public function test_join_date_is_validated(): void
    {
        $user = $this->manager();
        $group = TrainingGroup::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->set('memberJoinedOn', BusinessDate::today()->addDay()->format('Y-m-d'))
            ->call('addMember', $client->id)
            ->assertHasErrors(['memberJoinedOn' => 'before_or_equal'])
            ->set('memberJoinedOn', '1999-01-01')
            ->call('addMember', $client->id)
            ->assertHasErrors(['memberJoinedOn' => 'after_or_equal']);

        $this->assertSame(0, $group->members()->count());
    }

    public function test_removing_a_member_keeps_history_and_allows_rejoining(): void
    {
        $user = $this->manager();
        $member = TrainingGroupMember::factory()->create(['joined_on' => '2026-10-01']);
        $group = $member->group;

        Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->call('startRemovingMember', $member->id)
            ->set('memberLeftOn', '2026-09-30')
            ->call('removeMember')
            ->assertHasErrors(['memberLeftOn' => 'after_or_equal'])
            ->set('memberLeftOn', '2026-11-30')
            ->set('memberLeftReason', 'Schedule clash')
            ->call('removeMember')
            ->assertHasNoErrors()
            ->assertSee('Past members (1)');

        $member->refresh();
        $this->assertSame('2026-11-30', $member->left_on->format('Y-m-d'));
        $this->assertSame('Schedule clash', $member->left_reason);
        $this->assertSame($user->id, (int) $member->left_by);

        Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->call('addMember', $member->client_id)
            ->assertHasNoErrors();
        $this->assertSame(2, $group->members()->count());
    }

    public function test_assign_several_trainers_and_end_one(): void
    {
        $user = $this->manager();
        $group = TrainingGroup::factory()->create();
        [$t1, $t2] = TrainerProfile::factory()->count(2)->create();
        $inactive = TrainerProfile::factory()->inactive()->create();

        $component = Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->set('trainerId', (string) $t1->id)->call('assignTrainer')->assertHasNoErrors()
            ->set('trainerId', (string) $t2->id)->call('assignTrainer')->assertHasNoErrors()
            ->set('trainerId', (string) $t1->id)->call('assignTrainer')->assertHasErrors('trainerId')
            ->set('trainerId', (string) $inactive->id)->call('assignTrainer')->assertHasErrors('trainerId');

        $this->assertSame(2, $group->currentTrainers()->count());

        $row = $group->trainers()->where('trainer_profile_id', $t1->id)->firstOrFail();
        $component->call('startEndingTrainer', $row->id)
            ->set('trainerEndReason', 'Changed shift')
            ->call('endTrainer')
            ->assertHasNoErrors()
            ->assertSee('Past trainers (1)');

        $row->refresh();
        $this->assertFalse($row->isCurrent());
        $this->assertSame('Changed shift', $row->end_reason);
        $this->assertSame(1, $group->currentTrainers()->count());

        $closed = TrainingGroup::factory()->inactive()->create();
        Livewire::actingAs($user)->test(Show::class, ['group' => $closed])
            ->set('trainerId', (string) $t2->id)->call('assignTrainer')->assertHasErrors('trainerId');
    }

    public function test_rows_are_loaded_through_the_group(): void
    {
        $user = $this->manager();
        $group = TrainingGroup::factory()->create();
        $otherMember = TrainingGroupMember::factory()->create();
        $otherTrainer = TrainingGroupTrainer::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->call('startRemovingMember', $otherMember->id));
        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)->test(Show::class, ['group' => $group])
            ->call('startEndingTrainer', $otherTrainer->id));
    }

    public function test_locked_ids(): void
    {
        $member = TrainingGroupMember::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->manager())->test(Show::class, ['group' => $member->group])
            ->set('removingMemberId', $member->id);
    }

    public function test_viewers_cannot_change_members_or_trainers(): void
    {
        $viewer = $this->userWithPermissions('view training groups');
        $member = TrainingGroupMember::factory()->create();
        $row = TrainingGroupTrainer::factory()->create(['training_group_id' => $member->training_group_id]);
        $group = $member->group;
        $trainer = TrainerProfile::factory()->create();

        Livewire::actingAs($viewer)->test(Show::class, ['group' => $group])->call('addMember', Client::factory()->create()->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['group' => $group])->call('startRemovingMember', $member->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['group' => $group])->set('trainerId', (string) $trainer->id)->call('assignTrainer')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['group' => $group])->call('startEndingTrainer', $row->id)->assertForbidden();

        $this->assertSame(1, $group->members()->count());
        $this->assertSame(1, $group->trainers()->count());
    }

    public function test_deactivating_a_trainer_removes_them_from_groups(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $row = TrainingGroupTrainer::factory()->create();

        Livewire::actingAs($manager)->test(TrainerList::class)->call('deactivate', $row->trainer_profile_id);

        $row->refresh();
        $this->assertFalse($row->isCurrent());
        $this->assertSame(DeactivateTrainer::END_REASON, $row->end_reason);
    }

    public function test_client_profile_and_trainer_page_list_groups(): void
    {
        $member = TrainingGroupMember::factory()->create();
        $row = TrainingGroupTrainer::factory()->create(['training_group_id' => $member->training_group_id]);

        $this->actingAs($this->userWithPermissions('view clients'))->get("/clients/{$member->client_id}")
            ->assertOk()->assertSee($member->group->name);
        $this->actingAs($this->userWithPermissions('view trainers'))->get("/trainers/{$row->trainer_profile_id}")
            ->assertOk()->assertSee($member->group->name);
    }
}
