<?php

namespace Tests\Feature\TrainingGroups;

use App\Livewire\TrainingGroup\All;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class TrainingGroupManagementTest extends TestCase
{
    use RefreshDatabase;

    private function manager()
    {
        return $this->userWithPermissions('view training groups', 'manage training groups');
    }

    public function test_pages_need_a_permission(): void
    {
        $group = TrainingGroup::factory()->create(['name' => 'Bootcamp']);
        $nobody = $this->userWithPermissions('view clients', 'view trainers');

        $this->actingAs($nobody)->get('/training-groups')->assertForbidden();
        $this->actingAs($nobody)->get("/training-groups/{$group->id}")->assertForbidden();

        $viewer = $this->userWithPermissions('view training groups');
        $this->actingAs($viewer)->get('/training-groups')->assertOk()->assertSee('Bootcamp')->assertDontSee('Add Group');
        $this->actingAs($viewer)->get("/training-groups/{$group->id}")->assertOk()->assertSee('Bootcamp')->assertDontSee('Add a client');
    }

    public function test_manager_creates_edits_and_deactivates_a_group(): void
    {
        $user = $this->manager();

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', '  Morning Bootcamp ')
            ->set('form.description', 'Mon/Wed/Fri 6am')
            ->set('form.capacity', '12')
            ->call('save')
            ->assertHasNoErrors();

        $group = TrainingGroup::where('name', 'Morning Bootcamp')->firstOrFail();
        $this->assertSame(12, $group->capacity);
        $this->assertSame($user->id, (int) $group->created_by);

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal', $group->id)
            ->assertSet('form.capacity', '12')
            ->set('form.capacity', '')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertNull($group->fresh()->capacity);

        Livewire::actingAs($user)->test(All::class)->call('setActive', $group->id, false);
        $this->assertFalse($group->fresh()->is_active);

        Livewire::actingAs($user)->test(All::class)->call('setActive', $group->id, true);
        $this->assertTrue($group->fresh()->is_active);
    }

    public function test_validation_and_capacity_not_below_members(): void
    {
        $user = $this->manager();
        TrainingGroup::factory()->create(['name' => 'Taken']);
        $group = TrainingGroup::factory()->create(['capacity' => 5]);
        TrainingGroupMember::factory()->count(3)->create(['training_group_id' => $group->id]);
        TrainingGroupMember::factory()->left()->create(['training_group_id' => $group->id]);

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal')
            ->set('form.name', 'Taken')
            ->set('form.capacity', '0')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique', 'form.capacity' => 'min']);

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditModal', $group->id)
            ->set('form.capacity', '2')
            ->call('save')
            ->assertHasErrors(['form.capacity' => 'min'])
            ->set('form.capacity', '3')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(3, $group->fresh()->capacity);
    }

    public function test_viewers_cannot_manage(): void
    {
        $group = TrainingGroup::factory()->create();
        $viewer = $this->userWithPermissions('view training groups');

        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('openAddEditModal', $group->id)->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('save')->assertForbidden();
        Livewire::actingAs($viewer)->test(All::class)->call('setActive', $group->id, false)->assertForbidden();

        $this->assertTrue($group->fresh()->is_active);
    }

    public function test_group_id_is_locked(): void
    {
        $group = TrainingGroup::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->manager())->test(All::class)->set('groupId', $group->id);
    }

    public function test_list_filters_by_status_and_search(): void
    {
        $viewer = $this->userWithPermissions('view training groups');
        TrainingGroup::factory()->create(['name' => 'Spin Class']);
        TrainingGroup::factory()->inactive()->create(['name' => 'Old Yoga']);

        Livewire::actingAs($viewer)->test(All::class)
            ->assertSee('Spin Class')->assertDontSee('Old Yoga')
            ->set('statusFilter', 'inactive')
            ->assertSee('Old Yoga')->assertDontSee('Spin Class')
            ->set('statusFilter', '')
            ->set('search', 'spin')
            ->assertSee('Spin Class')->assertDontSee('Old Yoga');
    }

    public function test_menu_shows_groups_to_viewers_and_trainers_only(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/clients')
            ->assertOk()->assertDontSee('/training-groups');
        $this->actingAs($this->userWithPermissions('view training groups'))->get('/training-groups')
            ->assertOk()->assertSee('/training-groups');
        $this->actingAs($this->userWithPermissions('view assigned clients'))->get('/clients')
            ->assertOk()->assertSee('/training-groups');
    }
}
