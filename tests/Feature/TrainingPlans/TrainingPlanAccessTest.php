<?php

namespace Tests\Feature\TrainingPlans;

use App\Livewire\TrainingPlan\Plans;
use App\Livewire\TrainingPlan\Show;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingPlan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Plan visibility follows the client / group (R36). */
class TrainingPlanAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: TrainerProfile} */
    private function trainer(): array
    {
        $user = $this->userWithPermissions('view assigned clients', 'view training plans', 'manage training plans');

        return [$user, TrainerProfile::factory()->create(['user_id' => $user->id])];
    }

    public function test_trainer_reaches_only_plans_of_own_clients_and_groups(): void
    {
        [$user, $profile] = $this->trainer();
        $mine = Client::factory()->create();
        ClientTrainerAssignment::factory()->create(['client_id' => $mine->id, 'trainer_profile_id' => $profile->id]);
        $led = TrainingGroup::factory()->create();
        TrainingGroupTrainer::factory()->create(['training_group_id' => $led->id, 'trainer_profile_id' => $profile->id]);

        $minePlan = TrainingPlan::factory()->create(['client_id' => $mine->id, 'name' => 'Mine plan']);
        $groupPlan = TrainingPlan::factory()->forGroup($led)->create();
        $otherPlan = TrainingPlan::factory()->create();
        $otherGroupPlan = TrainingPlan::factory()->forGroup()->create();

        $this->actingAs($user)->get("/training-plans/{$minePlan->id}")->assertOk()->assertSee('Mine plan');
        $this->actingAs($user)->get("/training-plans/{$groupPlan->id}")->assertOk();
        $this->actingAs($user)->get("/training-plans/{$otherPlan->id}")->assertForbidden();
        $this->actingAs($user)->get("/training-plans/{$otherGroupPlan->id}")->assertForbidden();

        Livewire::actingAs($user)->test(Show::class, ['plan' => $otherPlan])->assertForbidden();
        Livewire::actingAs($user)->test(Plans::class, ['client' => $otherPlan->client])->assertForbidden();
    }

    public function test_plans_need_the_plan_permission(): void
    {
        $plan = TrainingPlan::factory()->create();
        $staff = $this->userWithPermissions('view clients');

        $this->actingAs($staff)->get("/training-plans/{$plan->id}")->assertForbidden();
        $this->actingAs($staff)->get("/clients/{$plan->client_id}")->assertOk()->assertDontSee('Training Plans');
    }

    public function test_view_only_staff_cannot_change_plans(): void
    {
        $plan = TrainingPlan::factory()->create();
        $viewer = $this->userWithPermissions('view clients', 'view training plans');

        $this->actingAs($viewer)->get("/training-plans/{$plan->id}")->assertOk()->assertDontSee('Edit details');
        $this->actingAs($viewer)->get("/clients/{$plan->client_id}")->assertOk()->assertSee('Training Plans')->assertDontSee('New Plan');

        Livewire::actingAs($viewer)->test(Show::class, ['plan' => $plan])->call('openDetailsModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['plan' => $plan])->call('deletePlan')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['plan' => $plan])->call('openWorkoutModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(Plans::class, ['client' => $plan->client])->call('save')->assertForbidden();

        $this->assertNotSoftDeleted($plan);
    }

    public function test_client_profile_lists_own_and_current_group_plans(): void
    {
        $client = Client::factory()->create();
        $group = TrainingGroup::factory()->create(['name' => 'Morning crew']);
        TrainingGroupMember::factory()->create(['training_group_id' => $group->id, 'client_id' => $client->id]);
        $left = TrainingGroup::factory()->create();
        TrainingGroupMember::factory()->left()->create(['training_group_id' => $left->id, 'client_id' => $client->id]);

        TrainingPlan::factory()->create(['client_id' => $client->id, 'name' => 'Own plan']);
        TrainingPlan::factory()->forGroup($group)->create(['name' => 'Crew plan']);
        TrainingPlan::factory()->forGroup($left)->create(['name' => 'Old group plan']);
        TrainingPlan::factory()->create(['name' => 'Someone else plan']);

        Livewire::actingAs($this->adminUser())->test(Plans::class, ['client' => $client])
            ->assertSee('Own plan')->assertSee('Crew plan')->assertSee('Morning crew')
            ->assertDontSee('Old group plan')->assertDontSee('Someone else plan');

        $this->actingAs($this->adminUser())->get("/training-groups/{$group->id}")->assertOk()->assertSee('Crew plan');
    }

    public function test_trainer_role_starts_with_plan_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::findByName(TrainerProfile::ROLE);

        $this->assertTrue($role->hasPermissionTo('view training plans'));
        $this->assertTrue($role->hasPermissionTo('manage training plans'));
    }
}
