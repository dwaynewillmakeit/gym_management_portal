<?php

namespace Tests\Feature\Routines;

use App\Livewire\Routine\All;
use App\Livewire\Routine\Show;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\TrainerProfile;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Routines are private to their owner (C42, R33). */
class RoutineAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_need_a_routine_permission(): void
    {
        $nobody = $this->userWithPermissions('view exercises');
        $routine = Routine::factory()->create();

        $this->actingAs($nobody)->get('/routines')->assertForbidden();
        $this->actingAs($nobody)->get("/routines/{$routine->id}")->assertForbidden();
        $this->actingAs($nobody)->get('/clients')->assertForbidden();
    }

    public function test_trainer_sees_and_opens_only_own_routines(): void
    {
        $me = $this->userWithPermissions('manage routines');
        $mine = Routine::factory()->create(['owner_id' => $me->id, 'name' => 'My leg day']);
        $theirs = Routine::factory()->create(['name' => 'Someone else push day']);

        $this->actingAs($me)->get('/routines')->assertOk()
            ->assertSee('My Routines')->assertSee('My leg day')->assertDontSee('Someone else push day');
        $this->actingAs($me)->get("/routines/{$mine->id}")->assertOk();
        $this->actingAs($me)->get("/routines/{$theirs->id}")->assertForbidden();
    }

    public function test_actions_on_someone_elses_routine_are_forbidden(): void
    {
        $me = $this->userWithPermissions('manage routines');
        $mine = Routine::factory()->create(['owner_id' => $me->id]);
        $theirs = Routine::factory()->create();
        $row = RoutineExercise::factory()->create(['routine_id' => $theirs->id]);

        // Mounting someone else's routine is forbidden.
        Livewire::actingAs($me)->test(Show::class, ['routine' => $theirs])->assertForbidden();

        // A row from another routine can't be reached through mine.
        $this->assertThrows(fn () => Livewire::actingAs($me)->test(Show::class, ['routine' => $mine])
            ->call('openExerciseModal', $row->id), ModelNotFoundException::class);
        $this->assertThrows(fn () => Livewire::actingAs($me)->test(Show::class, ['routine' => $mine])
            ->call('removeExercise', $row->id), ModelNotFoundException::class);
        Livewire::actingAs($me)->test(Show::class, ['routine' => $mine])
            ->call('moveExercise', $row->id, -1)
            ->assertNotFound();

        $this->assertNotSoftDeleted($row);
    }

    public function test_manage_all_sees_everyone_and_filters_by_owner(): void
    {
        $manager = $this->userWithPermissions('manage all routines');
        $a = Routine::factory()->create(['name' => 'Alpha routine']);
        $b = Routine::factory()->create(['name' => 'Beta routine']);

        Livewire::actingAs($manager)->test(All::class)
            ->assertSee('Workout Routines')->assertSee('Alpha routine')->assertSee('Beta routine')
            ->assertSee($a->owner->name)
            ->set('ownerFilter', (string) $b->owner_id)
            ->assertSee('Beta routine')->assertDontSee('Alpha routine');

        $this->actingAs($manager)->get("/routines/{$a->id}")->assertOk();
    }

    public function test_new_routine_belongs_to_creator_and_names_are_unique_per_owner(): void
    {
        $me = $this->userWithPermissions('manage routines');
        Routine::factory()->create(['name' => 'Full body A']); // another owner

        Livewire::actingAs($me)->test(All::class)
            ->call('openAddModal')
            ->set('form.name', ' Full body A ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $routine = Routine::where('owner_id', $me->id)->firstOrFail();
        $this->assertSame('Full body A', $routine->name);
        $this->assertSame($me->id, (int) $routine->created_by);

        Livewire::actingAs($me)->test(All::class)
            ->call('openAddModal')
            ->set('form.name', 'Full body A')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique']);
    }

    public function test_menu_and_trainer_role(): void
    {
        $this->actingAs($this->userWithPermissions('view exercises'))->get('/exercises')->assertOk()->assertDontSee('/routines');
        $this->actingAs($this->userWithPermissions('manage routines'))->get('/routines')->assertOk()->assertSee('/routines');

        $this->seed(PermissionSeeder::class);
        $role = Role::findByName(TrainerProfile::ROLE);
        $this->assertTrue($role->hasPermissionTo('manage routines'));
        $this->assertFalse($role->hasPermissionTo('manage all routines'));
    }
}
