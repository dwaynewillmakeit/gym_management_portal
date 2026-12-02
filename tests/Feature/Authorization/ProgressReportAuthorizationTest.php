<?php

namespace Tests\Feature\Authorization;

use App\Http\Livewire\ProgressReport\Show;
use App\Models\Client;
use App\Models\ProgressReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgressReportAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_a_notice_instead_of_reports_without_view_permission(): void
    {
        $user = $this->userWithPermissions('view clients');
        $report = ProgressReport::factory()->create(['weight' => '987']);

        $this->actingAs($user)->get("/clients/{$report->client_id}")
            ->assertOk()
            ->assertSee("You don't have permission to view progress reports", false)
            ->assertDontSee('987');
    }

    public function test_cannot_add_a_report_without_add_permission(): void
    {
        $user = $this->userWithPermissions('view progress reports');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])
            ->call('openAddEditProgressReportModal')
            ->assertForbidden();

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])
            ->set('progressReport.date', '2026-03-01')
            ->set('progressReport.weight', '150')
            ->set('progressReport.waist', '30')
            ->set('progressReport.thigh', '20')
            ->set('progressReport.leg', '15')
            ->set('progressReport.arm', '12')
            ->set('progressReport.bust', '36')
            ->call('save')
            ->assertForbidden();

        $this->assertSame(0, ProgressReport::count());
    }

    public function test_user_with_add_permission_can_add_a_report(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'add progress reports');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $client])
            ->call('openAddEditProgressReportModal')
            ->set('progressReport.date', '2026-03-01')
            ->set('progressReport.weight', '150')
            ->set('progressReport.waist', '30')
            ->set('progressReport.thigh', '20')
            ->set('progressReport.leg', '15')
            ->set('progressReport.arm', '12')
            ->set('progressReport.bust', '36')
            ->call('save')
            ->assertHasNoErrors();

        $report = ProgressReport::firstOrFail();
        $this->assertSame($client->id, (int) $report->client_id);
        $this->assertSame($user->id, (int) $report->created_by);
    }

    public function test_cannot_delete_without_delete_permission(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'edit progress reports');
        $report = ProgressReport::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $report->client])
            ->call('delete', $report->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($report);
    }

    public function test_cannot_delete_another_clients_report_from_this_profile(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'delete progress reports');
        $thisClient = Client::factory()->create();
        $otherReport = ProgressReport::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)
            ->test(Show::class, ['client' => $thisClient])
            ->call('delete', $otherReport->id));

        $this->assertNotSoftDeleted($otherReport);
    }

    public function test_cannot_open_another_clients_report_for_editing(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'edit progress reports');
        $thisClient = Client::factory()->create();
        $otherReport = ProgressReport::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($user)
            ->test(Show::class, ['client' => $thisClient])
            ->call('openAddEditProgressReportModal', $otherReport->id));
    }

    public function test_delete_soft_deletes_and_records_who_deleted(): void
    {
        $user = $this->userWithPermissions('view progress reports', 'delete progress reports');
        $report = ProgressReport::factory()->create();

        Livewire::actingAs($user)->test(Show::class, ['client' => $report->client])
            ->call('delete', $report->id);

        $this->assertSoftDeleted($report);
        $this->assertSame($user->id, (int) ProgressReport::withTrashed()->find($report->id)->deleted_by);
    }

    public function test_editing_keeps_the_original_creator(): void
    {
        $report = ProgressReport::factory()->create();
        $creatorId = (int) $report->created_by;
        $editor = $this->userWithPermissions('view progress reports', 'edit progress reports');

        Livewire::actingAs($editor)->test(Show::class, ['client' => $report->client])
            ->call('openAddEditProgressReportModal', $report->id)
            ->set('progressReport.weight', '170')
            ->call('save')
            ->assertHasNoErrors();

        $report->refresh();
        $this->assertSame('170', (string) $report->weight);
        $this->assertSame($creatorId, (int) $report->created_by);
        $this->assertSame($editor->id, (int) $report->updated_by);
    }
}
