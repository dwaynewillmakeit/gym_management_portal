<?php

namespace Tests\Feature\Trainers;

use App\Actions\Trainers\DeactivateTrainer;
use App\Livewire\Trainer\All;
use App\Livewire\Trainer\Show;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TrainerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_need_view_trainers(): void
    {
        $trainer = TrainerProfile::factory()->create();
        $nobody = $this->userWithPermissions('view clients', 'assign trainers');

        $this->actingAs($nobody)->get('/trainers')->assertForbidden();
        $this->actingAs($nobody)->get("/trainers/{$trainer->id}")->assertForbidden();

        $viewer = $this->userWithPermissions('view trainers');
        $this->actingAs($viewer)->get('/trainers')->assertOk()->assertSee($trainer->user->name)->assertDontSee('Add Trainer');
        $this->actingAs($viewer)->get("/trainers/{$trainer->id}")->assertOk()->assertSee($trainer->user->name);
    }

    public function test_trainers_menu_is_permission_aware(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/clients')
            ->assertOk()->assertDontSee('/trainers');

        $this->actingAs($this->userWithPermissions('view clients', 'view trainers'))->get('/clients')
            ->assertOk()->assertSee('/trainers');
    }

    public function test_seeder_creates_trainer_role_once_and_keeps_later_changes(): void
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::findByName(TrainerProfile::ROLE);
        $this->assertTrue($role->hasPermissionTo('view assigned clients'));
        $this->assertFalse($role->hasPermissionTo('view clients'));

        $role->revokePermissionTo('view assigned clients');
        $this->seed(PermissionSeeder::class);

        $this->assertFalse($role->fresh()->hasPermissionTo('view assigned clients'));
    }

    public function test_manager_onboards_a_trainer_from_a_staff_account(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $staff = User::factory()->create(['name' => 'Tara Trainer']);

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditModal')
            ->assertSee('Tara Trainer')
            ->set('form.user_id', (string) $staff->id)
            ->set('form.phone', '876-555-0199')
            ->set('form.specialties', '  Weight loss ')
            ->set('form.started_on', '2026-01-15')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('trainers.all'));

        $profile = TrainerProfile::where('user_id', $staff->id)->firstOrFail();
        $this->assertSame('Weight loss', $profile->specialties);
        $this->assertSame('2026-01-15', $profile->started_on->format('Y-m-d'));
        $this->assertTrue($profile->is_active);
        $this->assertSame($manager->id, (int) $profile->created_by);
        $this->assertTrue($staff->fresh()->hasRole(TrainerProfile::ROLE));
    }

    public function test_onboarding_rejects_inactive_or_existing_trainers(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $disabled = User::factory()->create(['is_active' => false]);
        $existing = TrainerProfile::factory()->create();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.user_id', (string) $disabled->id)
            ->call('save')
            ->assertHasErrors(['form.user_id' => 'exists'])
            ->set('form.user_id', (string) $existing->user_id)
            ->call('save')
            ->assertHasErrors(['form.user_id' => 'unique'])
            ->set('form.user_id', '')
            ->set('form.phone', 'call me')
            ->call('save')
            ->assertHasErrors(['form.user_id' => 'required', 'form.phone' => 'regex']);

        $this->assertSame(1, TrainerProfile::count());
    }

    public function test_viewers_cannot_onboard_edit_or_deactivate(): void
    {
        $trainer = TrainerProfile::factory()->create();
        $viewer = $this->userWithPermissions('view trainers');

        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal', $trainer->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('save')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('deactivate', $trainer->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('reactivate', $trainer->id)->assertForbidden();

        $this->assertTrue($trainer->fresh()->is_active);
    }

    public function test_manager_edits_profile_but_cannot_change_the_account(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $trainer = TrainerProfile::factory()->create();
        $other = User::factory()->create();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditModal', $trainer->id)
            ->assertSet('form.phone', '876-555-0100')
            ->set('form.user_id', (string) $other->id)
            ->set('form.specialties', 'Boxing')
            ->set('form.phone', '')
            ->call('save')
            ->assertHasNoErrors();

        $trainer->refresh();
        $this->assertSame('Boxing', $trainer->specialties);
        $this->assertNull($trainer->phone);
        $this->assertNotSame($other->id, $trainer->user_id);
        $this->assertSame($manager->id, (int) $trainer->updated_by);
    }

    public function test_trainer_id_is_locked(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $trainer = TrainerProfile::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($manager)->test(All::class)->set('trainerId', $trainer->id);
    }

    public function test_deactivating_ends_current_assignments_and_reactivating_does_not_restore_them(): void
    {
        $manager = $this->userWithPermissions('view trainers', 'manage trainers');
        $trainer = TrainerProfile::factory()->create();
        $current = ClientTrainerAssignment::factory()->count(2)->create(['trainer_profile_id' => $trainer->id]);
        $old = ClientTrainerAssignment::factory()->ended('2026-01-01')->create(['trainer_profile_id' => $trainer->id]);
        $otherTrainers = ClientTrainerAssignment::factory()->create();

        Livewire::actingAs($manager)->test(All::class)
            ->call('deactivate', $trainer->id)
            ->assertRedirect(route('trainers.all'));

        $this->assertFalse($trainer->fresh()->is_active);
        foreach ($current as $assignment) {
            $assignment->refresh();
            $this->assertFalse($assignment->isCurrent());
            $this->assertSame(DeactivateTrainer::END_REASON, $assignment->end_reason);
            $this->assertSame($manager->id, (int) $assignment->ended_by);
        }
        $this->assertSame('2026-01-01', $old->fresh()->ended_on->format('Y-m-d'));
        $this->assertTrue($otherTrainers->fresh()->isCurrent());

        Livewire::actingAs($manager)->test(All::class)->call('reactivate', $trainer->id);

        $this->assertTrue($trainer->fresh()->is_active);
        $this->assertSame(0, $trainer->currentAssignments()->count());
    }

    public function test_list_filters_by_status_and_search(): void
    {
        $viewer = $this->userWithPermissions('view trainers');
        TrainerProfile::factory()->for(User::factory()->state(['name' => 'Active Annie']))->create();
        TrainerProfile::factory()->inactive()->for(User::factory()->state(['name' => 'Gone Gary']))->create();

        Livewire::actingAs($viewer)->test(All::class)
            ->assertSee('Active Annie')->assertDontSee('Gone Gary')
            ->set('statusFilter', 'inactive')
            ->assertSee('Gone Gary')->assertDontSee('Active Annie')
            ->set('statusFilter', '')
            ->set('search', 'annie')
            ->assertSee('Active Annie')->assertDontSee('Gone Gary');
    }

    public function test_detail_page_lists_current_and_past_clients(): void
    {
        $viewer = $this->userWithPermissions('view trainers');
        $trainer = TrainerProfile::factory()->create();
        $current = ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $trainer->id]);
        $past = ClientTrainerAssignment::factory()->ended()->create(['trainer_profile_id' => $trainer->id]);

        Livewire::actingAs($viewer)->test(Show::class, ['trainer' => $trainer])
            ->assertSee($current->client->name)
            ->assertSee($past->client->name)
            ->assertSee('Finished');
    }
}
