<?php

namespace Tests\Feature\Clients;

use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\ProgressReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyAssessmentBackfillTest extends TestCase
{
    use RefreshDatabase;

    /** Realistic legacy rows, including the messy values staff typed into free-text fields. */
    private function seedLegacy(): array
    {
        $clean = Client::factory()->create([
            'start_date' => '2025-03-01', 'bmi' => '24', 'bone' => '3', 'muscle' => '40', 'fat' => '20', 'water' => '55',
        ]);
        $messy = Client::factory()->create([
            'start_date' => '2025-05-10', 'bmi' => '27.5', 'bone' => 'n/a', 'muscle' => '45 lbs', 'fat' => '31%', 'water' => '50,5',
        ]);
        $empty = Client::factory()->withoutLegacyMeasurements()->create();

        $r1 = ProgressReport::factory()->create([
            'client_id' => $clean->id, 'date' => '2025-04-01',
            'weight' => '182 lbs', 'waist' => '34"', 'thigh' => '22', 'leg' => '15', 'arm' => '13.25', 'bust' => '40',
        ]);
        $r2 = ProgressReport::factory()->create([
            'client_id' => $messy->id, 'date' => '2025-06-10',
            'weight' => '85kg', 'waist' => '36', 'thigh' => '-', 'leg' => '1800', 'arm' => '14', 'bust' => '42 in',
        ]);
        $deleted = ProgressReport::factory()->create(['client_id' => $clean->id, 'date' => '2025-05-01']);
        $deleted->delete();

        return compact('clean', 'messy', 'empty', 'r1', 'r2', 'deleted');
    }

    private function legacySnapshot(): array
    {
        return [
            DB::table('clients')->orderBy('id')->get(['id', 'bmi', 'bone', 'muscle', 'fat', 'water'])->toArray(),
            DB::table('progress_reports')->orderBy('id')->get()->toArray(),
        ];
    }

    public function test_dry_run_reports_without_changing_anything(): void
    {
        $this->seedLegacy();
        $before = $this->legacySnapshot();

        $this->artisan('assessments:backfill-legacy')
            ->expectsOutputToContain('Dry run only')
            ->expectsOutputToContain('85kg')
            ->assertSuccessful();

        $this->assertSame(0, BodyAssessment::count());
        $this->assertEquals($before, $this->legacySnapshot());
    }

    public function test_execute_copies_values_and_preserves_unconvertible_text(): void
    {
        ['clean' => $clean, 'messy' => $messy, 'empty' => $empty, 'r1' => $r1, 'r2' => $r2, 'deleted' => $deleted] = $this->seedLegacy();
        $before = $this->legacySnapshot();

        $this->artisan('assessments:backfill-legacy --execute')
            ->expectsOutputToContain('Created 4 assessment(s).')
            ->expectsOutputToContain('Source rows (clients, progress_reports) are unchanged.')
            ->assertSuccessful();

        $this->assertEquals($before, $this->legacySnapshot(), 'Old columns and table untouched.');

        $initial = BodyAssessment::where('legacy_source', 'client_initial')->where('legacy_id', $clean->id)->firstOrFail();
        $this->assertTrue($initial->is_initial);
        $this->assertSame('2025-03-01', $initial->assessed_on->format('Y-m-d'));
        $this->assertSame(['24.00', '3.00', '40.00', '20.00', '55.00'], [$initial->bmi, $initial->bone, $initial->muscle, $initial->body_fat, $initial->water]);
        $this->assertNull($initial->legacy_unparsed);
        $this->assertSame((int) $clean->created_by, (int) $initial->created_by);

        $messyInitial = BodyAssessment::where('legacy_source', 'client_initial')->where('legacy_id', $messy->id)->firstOrFail();
        $this->assertSame(['27.50', null, '45.00', '31.00', null], [$messyInitial->bmi, $messyInitial->bone, $messyInitial->muscle, $messyInitial->body_fat, $messyInitial->water]);
        $this->assertSame(['water' => '50,5'], $messyInitial->legacy_unparsed);

        $this->assertFalse(BodyAssessment::where('client_id', $empty->id)->exists(), 'No empty assessments invented.');

        $a1 = BodyAssessment::where('legacy_source', 'progress_report')->where('legacy_id', $r1->id)->firstOrFail();
        $this->assertFalse($a1->is_initial);
        $this->assertSame('2025-04-01', $a1->assessed_on->format('Y-m-d'));
        $this->assertSame(['182.00', '34.00', '22.00', '15.00', '13.25', '40.00'], [$a1->weight, $a1->waist, $a1->thigh, $a1->leg, $a1->arm, $a1->bust]);

        $a2 = BodyAssessment::where('legacy_source', 'progress_report')->where('legacy_id', $r2->id)->firstOrFail();
        $this->assertNull($a2->weight);
        $this->assertNull($a2->leg);
        $this->assertNull($a2->thigh);
        $this->assertSame('42.00', $a2->bust);
        $this->assertSame(['weight' => '85kg', 'leg' => '1800'], $a2->legacy_unparsed);

        $this->assertFalse(BodyAssessment::where('legacy_id', $deleted->id)->where('legacy_source', 'progress_report')->exists());
    }

    public function test_backfill_is_idempotent(): void
    {
        $this->seedLegacy();

        $this->artisan('assessments:backfill-legacy --execute')->assertSuccessful();
        $count = BodyAssessment::count();

        $this->artisan('assessments:backfill-legacy --execute')
            ->expectsOutputToContain('Created 0 assessment(s).')
            ->assertSuccessful();
        $this->assertSame($count, BodyAssessment::count());
    }

    public function test_deleted_migrated_assessment_is_not_recreated(): void
    {
        ['r1' => $r1] = $this->seedLegacy();
        $this->artisan('assessments:backfill-legacy --execute')->assertSuccessful();

        BodyAssessment::where('legacy_source', 'progress_report')->where('legacy_id', $r1->id)->firstOrFail()->delete();
        $this->artisan('assessments:backfill-legacy --execute')->expectsOutputToContain('Created 0 assessment(s).');

        $this->assertSame(1, BodyAssessment::withTrashed()->where('legacy_source', 'progress_report')->where('legacy_id', $r1->id)->count());
    }
}
