<?php

namespace Tests\Feature\Authorization;

use App\Livewire\Client\Assessments;
use App\Models\BodyAssessment;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Assessments reuse the progress report permissions (decisions R16). */
class AssessmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_hides_the_assessments_tab_without_view_permission(): void
    {
        $user = $this->userWithPermissions('view clients');
        $a = BodyAssessment::factory()->create(['weight' => '613.25']);

        // Redesign C92: the tab (and the overview snapshot) are left out entirely.
        $this->actingAs($user)->get("/clients/{$a->client_id}")
            ->assertOk()
            ->assertDontSee("show('assessments')", false)
            ->assertDontSee('Progress Snapshot')
            ->assertDontSee('613.25');
    }

    public function test_cannot_add_without_add_permission(): void
    {
        $user = $this->userWithPermissions('view progress reports');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $client])
            ->call('openAddEditModal')->assertForbidden();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $client])
            ->set('form.assessed_on', '2026-03-01')->set('form.values.weight', '150')
            ->call('save')->assertForbidden();

        $this->assertSame(0, BodyAssessment::count());
    }

    public function test_cannot_delete_without_delete_permission(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'edit progress reports');
        $a = BodyAssessment::factory()->create();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $a->client])
            ->call('openDeleteModal', $a->id)->assertForbidden();

        $this->assertNotSoftDeleted($a);
    }

    public function test_cannot_touch_another_clients_assessment_from_this_profile(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'edit progress reports', 'delete progress reports');
        $thisClient = Client::factory()->create();
        $other = BodyAssessment::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)
            ->test(Assessments::class, ['client' => $thisClient])
            ->call('openAddEditModal', $other->id));

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)
            ->test(Assessments::class, ['client' => $thisClient])
            ->call('openDeleteModal', $other->id));

        $this->assertNotSoftDeleted($other);
    }

    public function test_delete_soft_deletes_and_records_who_deleted(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'delete progress reports');
        $a = BodyAssessment::factory()->create();

        Livewire::actingAs($user)->test(Assessments::class, ['client' => $a->client])
            ->call('openDeleteModal', $a->id)
            ->call('delete');

        $this->assertSoftDeleted($a);
        $this->assertSame($user->id, (int) BodyAssessment::withTrashed()->find($a->id)->deleted_by);
    }

    public function test_editing_keeps_the_original_creator(): void
    {
        $a = BodyAssessment::factory()->create(['weight' => '160.00']);
        $creatorId = (int) $a->created_by;
        $editor = $this->userWithPermissions('view progress reports', 'edit progress reports');

        Livewire::actingAs($editor)->test(Assessments::class, ['client' => $a->client])
            ->call('openAddEditModal', $a->id)
            ->assertSet('form.values.weight', '160')
            ->set('form.values.weight', '170.5')
            ->call('save')
            ->assertHasNoErrors();

        $a->refresh();
        $this->assertSame('170.50', $a->weight);
        $this->assertSame($creatorId, (int) $a->created_by);
        $this->assertSame($editor->id, (int) $a->updated_by);
    }

    public function test_locked_ids_cannot_be_changed_from_the_browser(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'edit progress reports', 'delete progress reports');
        $a = BodyAssessment::factory()->create();

        foreach (['assessmentId', 'selectedAssessmentId'] as $property) {
            try {
                Livewire::actingAs($user)->test(Assessments::class, ['client' => $a->client])->set($property, 999);
                $this->fail("{$property} should be locked.");
            } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
