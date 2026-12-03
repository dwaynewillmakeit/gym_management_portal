<?php

namespace Tests\Feature\WorkoutLogs;

use App\Livewire\WorkoutLog\Editor;
use App\Livewire\WorkoutLog\Show;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Log visibility follows the client (R42). */
class WorkoutLogAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_trainer_reaches_only_logs_of_assigned_clients(): void
    {
        $user = $this->userWithPermissions('view assigned clients', 'view workout logs', 'manage workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $user->id]);
        $mine = Client::factory()->create();
        ClientTrainerAssignment::factory()->create(['client_id' => $mine->id, 'trainer_profile_id' => $profile->id]);
        $mineLog = WorkoutLog::factory()->create(['client_id' => $mine->id, 'name' => 'Mine log']);
        $otherLog = WorkoutLog::factory()->create(['name' => 'Other log']);

        $this->actingAs($user)->get("/clients/{$mine->id}")->assertOk()->assertSee('Mine log')->assertSee('Log Workout');
        $this->actingAs($user)->get("/workout-logs/{$mineLog->id}")->assertOk();
        $this->actingAs($user)->get("/workout-logs/{$mineLog->id}/edit")->assertOk();
        $this->actingAs($user)->get("/clients/{$mine->id}/workout-logs/new")->assertOk();

        $this->actingAs($user)->get("/workout-logs/{$otherLog->id}")->assertForbidden();
        $this->actingAs($user)->get("/workout-logs/{$otherLog->id}/edit")->assertForbidden();
        $this->actingAs($user)->get("/clients/{$otherLog->client_id}/workout-logs/new")->assertForbidden();
        Livewire::actingAs($user)->test(Show::class, ['log' => $otherLog])->assertForbidden();
    }

    public function test_view_only_users_cannot_change_logs(): void
    {
        $viewer = $this->userWithPermissions('view clients', 'view workout logs');
        $log = WorkoutLog::factory()->create();

        $this->actingAs($viewer)->get("/workout-logs/{$log->id}")->assertOk()->assertDontSee('Delete');
        $this->actingAs($viewer)->get("/workout-logs/{$log->id}/edit")->assertForbidden();
        $this->actingAs($viewer)->get("/clients/{$log->client_id}/workout-logs/new")->assertForbidden();
        $this->actingAs($viewer)->get("/clients/{$log->client_id}")->assertOk()->assertSee('Workout Logs')->assertDontSee('Log Workout');
        Livewire::actingAs($viewer)->test(Show::class, ['log' => $log])->call('deleteLog')->assertForbidden();
        $this->assertNotSoftDeleted($log);

        // Without the log permission the card is hidden.
        $this->actingAs($this->userWithPermissions('view clients'))->get("/clients/{$log->client_id}")->assertOk()->assertDontSee('Workout Logs');
    }

    public function test_permission_revoked_mid_edit_blocks_save(): void
    {
        $user = $this->userWithPermissions('view clients', 'view workout logs', 'manage workout logs');
        $client = Client::factory()->create();
        $test = Livewire::actingAs($user)->test(Editor::class, ['client' => $client]);

        $user->revokePermissionTo('manage workout logs');
        $test->call('addExercise')->assertForbidden();
    }

    public function test_plan_page_links_to_logging(): void
    {
        $user = $this->userWithPermissions('view clients', 'view training plans', 'view training sessions', 'view workout logs', 'manage workout logs');
        $plan = TrainingPlan::factory()->create();
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $plan->id]);
        $session = TrainingSession::factory()->create(['training_plan_id' => $plan->id, 'session_date' => BusinessDate::today()]);

        $this->actingAs($user)->get("/training-plans/{$plan->id}")->assertOk()
            ->assertSee(route('workout-logs.create', ['client' => $plan->client_id, 'workout' => $workout->id]), false)
            ->assertSee(route('workout-logs.create', ['client' => $plan->client_id, 'session' => $session->id]), false);

        $groupPlan = TrainingPlan::factory()->forGroup()->create();
        $groupWorkout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $groupPlan->id]);
        // Group plans link to the group log screen (MVP 11), never the individual editor.
        $this->actingAs($this->adminUser())->get("/training-plans/{$groupPlan->id}")->assertOk()
            ->assertSee(route('workout-logs.group-create', ['group' => $groupPlan->training_group_id, 'workout' => $groupWorkout->id]), false);
    }

    public function test_trainer_role_permissions(): void
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::findByName(TrainerProfile::ROLE);

        $this->assertTrue($role->hasPermissionTo('view workout logs'));
        $this->assertTrue($role->hasPermissionTo('manage workout logs'));
    }
}
