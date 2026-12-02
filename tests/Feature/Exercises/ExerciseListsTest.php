<?php

namespace Tests\Feature\Exercises;

use App\Enums\ExerciseListType;
use App\Livewire\Exercise\Lists;
use App\Models\Exercise;
use App\Models\ExerciseListItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ExerciseListsTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_entries_exist_after_migrating(): void
    {
        $this->assertTrue(ExerciseListItem::ofType(ExerciseListType::Category)->where('name', 'Strength')->exists());
        $this->assertTrue(ExerciseListItem::ofType(ExerciseListType::MuscleGroup)->where('name', 'Full body')->exists());
        $this->assertTrue(ExerciseListItem::ofType(ExerciseListType::Equipment)->where('name', 'None (bodyweight)')->exists());
    }

    public function test_manager_adds_renames_and_deactivates(): void
    {
        $user = $this->userWithPermissions('view exercises', 'manage exercises');

        Livewire::actingAs($user)->test(Lists::class)
            ->call('openAddEditModal', null, 'equipment')
            ->set('name', ' Battle ropes ')
            ->call('save')
            ->assertHasNoErrors();

        $item = ExerciseListItem::where('name', 'Battle ropes')->firstOrFail();
        $this->assertSame(ExerciseListType::Equipment, $item->type);

        Livewire::actingAs($user)->test(Lists::class)
            ->call('openAddEditModal', $item->id)
            ->assertSet('itemType', 'equipment')
            ->set('name', 'Battle rope')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Battle rope', $item->fresh()->name);
        $this->assertSame(ExerciseListType::Equipment, $item->fresh()->type);

        Livewire::actingAs($user)->test(Lists::class)->call('setActive', $item->id, false);
        $this->assertFalse($item->fresh()->is_active);
    }

    public function test_names_are_unique_per_list(): void
    {
        $user = $this->userWithPermissions('view exercises', 'manage exercises');

        Livewire::actingAs($user)->test(Lists::class)
            ->call('openAddEditModal', null, 'category')
            ->set('name', 'Strength')
            ->call('save')
            ->assertHasErrors(['name' => 'unique']);

        // "Core" exists as a category and a muscle group; a new list entry with another list's name is fine.
        Livewire::actingAs($user)->test(Lists::class)
            ->call('openAddEditModal', null, 'muscle_group')
            ->set('name', 'Cardio')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_list_type_is_locked(): void
    {
        $user = $this->userWithPermissions('view exercises', 'manage exercises');

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($user)->test(Lists::class)->set('itemType', 'equipment');
    }

    public function test_usage_counts_and_permission(): void
    {
        $category = ExerciseListItem::factory()->create(['name' => 'Test Mobility']);
        Exercise::factory()->count(2)->create(['category_id' => $category->id]);

        Livewire::actingAs($this->userWithPermissions('view exercises', 'manage exercises'))->test(Lists::class)
            ->assertSee('Test Mobility');

        Livewire::actingAs($this->userWithPermissions('view exercises'))->test(Lists::class)->assertForbidden();
        Livewire::actingAs($this->userWithPermissions('manage exercises'))->test(Lists::class)->assertOk();
        Livewire::actingAs($this->userWithPermissions('view exercises', 'manage exercises'))->test(Lists::class)
            ->assertViewHas('usage', fn ($usage) => ($usage['category'][$category->id] ?? 0) === 2);
    }
}
