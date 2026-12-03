<?php

namespace Tests\Feature\Exercises;

use App\Enums\ExerciseListType;
use App\Livewire\Exercise\All;
use App\Models\Exercise;
use App\Models\ExerciseListItem;
use App\Models\TrainerProfile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExerciseCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        return $this->userWithPermissions('view exercises', 'manage exercises');
    }

    private function item(ExerciseListType $type, string $name): ExerciseListItem
    {
        return ExerciseListItem::ofType($type)->where('name', $name)->firstOrFail();
    }

    /** Removes the starter exercises (C88) so a test controls every row in the list. */
    private function emptyCatalogue(): void
    {
        Exercise::query()->delete();
    }

    public function test_starter_exercises_are_present_and_linked(): void
    {
        $starters = Exercise::with('category')->get();

        $this->assertGreaterThanOrEqual(50, $starters->count());
        $this->assertTrue($starters->every(fn ($exercise) => $exercise->category !== null && $exercise->measureLabels() !== []));

        $squat = Exercise::where('name', 'Barbell Back Squat')->firstOrFail();
        $this->assertSame('Strength', $squat->category->name);
        $this->assertSame($this->item(ExerciseListType::MuscleGroup, 'Legs')->id, $squat->muscle_group_id);
        $this->assertSame($this->item(ExerciseListType::Equipment, 'Barbell')->id, $squat->equipment_id);
        $this->assertSame(['Reps', 'Weight'], $squat->measureLabels());
        $this->assertSame(['Duration'], Exercise::where('name', 'Plank')->firstOrFail()->measureLabels());
    }

    public function test_starter_migration_skips_existing_names(): void
    {
        $count = Exercise::count();
        Exercise::where('name', 'Plank')->firstOrFail()->forceFill(['instructions' => 'Staff version'])->save();
        Exercise::where('name', 'Crunch')->firstOrFail()->forceFill(['name' => 'CRUNCH'])->save();

        (require database_path('migrations/2026_12_03_000021_add_starter_exercises.php'))->up();

        $this->assertSame($count, Exercise::count());
        $this->assertSame('Staff version', Exercise::where('name', 'Plank')->value('instructions'));
    }

    public function test_pages_need_permissions(): void
    {
        $exercise = Exercise::factory()->create(['name' => 'Deadlift', 'instructions' => 'Hinge at the hips']);
        $nobody = $this->userWithPermissions('view clients');

        $this->actingAs($nobody)->get('/exercises')->assertForbidden();
        $this->actingAs($nobody)->get("/exercises/{$exercise->id}")->assertForbidden();
        $this->actingAs($nobody)->get('/exercises/lists')->assertForbidden();

        $viewer = $this->userWithPermissions('view exercises');
        $this->actingAs($viewer)->get('/exercises')->assertOk()->assertSee('Deadlift')->assertDontSee('Add Exercise');
        $this->actingAs($viewer)->get("/exercises/{$exercise->id}")->assertOk()->assertSee('Hinge at the hips');
        $this->actingAs($viewer)->get('/exercises/lists')->assertForbidden();
    }

    public function test_manager_adds_and_edits_an_exercise(): void
    {
        $user = $this->manager();
        $strength = $this->item(ExerciseListType::Category, 'Strength');
        $legs = $this->item(ExerciseListType::MuscleGroup, 'Legs');
        $barbell = $this->item(ExerciseListType::Equipment, 'Barbell');

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', '  Back squat ')
            ->set('form.category_id', (string) $strength->id)
            ->set('form.muscle_group_id', (string) $legs->id)
            ->set('form.equipment_id', (string) $barbell->id)
            ->set('form.tracks_reps', true)
            ->set('form.tracks_weight', true)
            ->set('form.instructions', 'Feet shoulder width')
            ->call('save')
            ->assertHasNoErrors();

        $exercise = Exercise::where('name', 'Back squat')->firstOrFail();
        $this->assertSame(['Reps', 'Weight'], $exercise->measureLabels());
        $this->assertSame($legs->id, $exercise->muscle_group_id);
        $this->assertSame($user->id, (int) $exercise->created_by);

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal', $exercise->id)
            ->assertSet('form.equipment_id', (string) $barbell->id)
            ->set('form.equipment_id', '')
            ->set('form.tracks_weight', false)
            ->call('save')
            ->assertHasNoErrors();

        $exercise->refresh();
        $this->assertNull($exercise->equipment_id);
        $this->assertSame(['Reps'], $exercise->measureLabels());
    }

    public function test_validation(): void
    {
        $this->emptyCatalogue();
        $user = $this->manager();
        Exercise::factory()->create(['name' => 'Plank']);
        $legs = $this->item(ExerciseListType::MuscleGroup, 'Legs');
        $inactive = ExerciseListItem::factory()->inactive()->create();

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', 'Plank')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique', 'form.category_id' => 'required', 'form.measures']);

        // A muscle group is not a category, and inactive entries can't be chosen.
        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', 'Lunge')
            ->set('form.category_id', (string) $legs->id)
            ->set('form.tracks_reps', true)
            ->call('save')
            ->assertHasErrors(['form.category_id' => 'exists'])
            ->set('form.category_id', (string) $inactive->id)
            ->call('save')
            ->assertHasErrors(['form.category_id' => 'exists']);

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', 'Lunge')
            ->set('form.category_id', (string) $this->item(ExerciseListType::Category, 'Strength')->id)
            ->call('save')
            ->assertHasErrors('form.measures');

        $this->assertSame(1, Exercise::count());
    }

    public function test_existing_exercise_keeps_an_entry_deactivated_later(): void
    {
        $user = $this->manager();
        $category = ExerciseListItem::factory()->create();
        $exercise = Exercise::factory()->create(['category_id' => $category->id]);
        $category->forceFill(['is_active' => false])->save();

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal', $exercise->id)
            ->assertSee($category->name . ' (inactive)')
            ->set('form.name', 'Renamed exercise')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Renamed exercise', $exercise->fresh()->name);
    }

    public function test_deactivate_and_reactivate(): void
    {
        $user = $this->manager();
        $exercise = Exercise::factory()->create();

        Livewire::actingAs($user)->test(All::class)->call('setActive', $exercise->id, false);
        $this->assertFalse($exercise->fresh()->is_active);

        Livewire::actingAs($user)->test(All::class)->call('setActive', $exercise->id, true);
        $this->assertTrue($exercise->fresh()->is_active);
    }

    public function test_viewers_cannot_manage(): void
    {
        $viewer = $this->userWithPermissions('view exercises');
        $exercise = Exercise::factory()->create();

        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal', $exercise->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('save')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('setActive', $exercise->id, false)->assertForbidden();

        $this->assertTrue($exercise->fresh()->is_active);
    }

    public function test_exercise_id_is_locked(): void
    {
        $exercise = Exercise::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->manager())->test(All::class)->set('exerciseId', $exercise->id);
    }

    public function test_filters(): void
    {
        $this->emptyCatalogue();
        $viewer = $this->userWithPermissions('view exercises');
        $cardio = $this->item(ExerciseListType::Category, 'Cardio');
        $treadmill = $this->item(ExerciseListType::Equipment, 'Treadmill');
        $core = $this->item(ExerciseListType::MuscleGroup, 'Core');
        Exercise::factory()->create(['name' => 'Treadmill run', 'category_id' => $cardio->id, 'equipment_id' => $treadmill->id]);
        Exercise::factory()->create(['name' => 'Crunch', 'muscle_group_id' => $core->id]);
        Exercise::factory()->inactive()->create(['name' => 'Old move']);

        Livewire::actingAs($viewer)->test(All::class)
            ->assertSee('Treadmill run')->assertSee('Crunch')->assertDontSee('Old move')
            ->set('categoryFilter', (string) $cardio->id)
            ->assertSee('Treadmill run')->assertDontSee('Crunch')
            ->call('clearFilters')
            ->set('muscleFilter', (string) $core->id)
            ->assertSee('Crunch')->assertDontSee('Treadmill run')
            ->call('clearFilters')
            ->set('equipmentFilter', (string) $treadmill->id)
            ->assertSee('Treadmill run')->assertDontSee('Crunch')
            ->call('clearFilters')
            ->set('search', 'crun')
            ->assertSee('Crunch')->assertDontSee('Treadmill run')
            ->call('clearFilters')
            ->set('statusFilter', 'inactive')
            ->assertSee('Old move')->assertDontSee('Crunch');
    }

    public function test_menu_and_trainer_role(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/clients')->assertOk()->assertDontSee('/exercises');
        $this->actingAs($this->userWithPermissions('view exercises'))->get('/exercises')->assertOk()->assertSee('/exercises');

        $this->seed(PermissionSeeder::class);
        $this->assertTrue(Role::findByName(TrainerProfile::ROLE)->hasPermissionTo('view exercises'));
        $this->assertFalse(Role::findByName(TrainerProfile::ROLE)->hasPermissionTo('manage exercises'));
    }
}
