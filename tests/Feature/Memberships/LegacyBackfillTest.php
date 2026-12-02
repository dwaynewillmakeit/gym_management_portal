<?php

namespace Tests\Feature\Memberships;

use App\Models\Client;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Support\Memberships\LegacyBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyBackfillTest extends TestCase
{
    use RefreshDatabase;

    private function payment(Client $client, string $start, string $end, string $amount = '5000.00', array $extra = []): PaymentRecord
    {
        return PaymentRecord::factory()->create(array_merge([
            'client_id' => $client->id,
            'date_paid' => $start,
            'period_start' => $start,
            'period_end' => $end,
            'amount' => $amount,
        ], $extra));
    }

    private function snapshot(): array
    {
        return DB::table('payment_records')->orderBy('id')
            ->get(['id', 'client_id', 'date_paid', 'period_start', 'period_end', 'amount', 'created_by', 'updated_by', 'deleted_by', 'deleted_at', 'created_at', 'updated_at'])
            ->map(fn ($r) => (array) $r)->all();
    }

    public function test_dry_run_reports_without_changing_anything(): void
    {
        $a = Client::factory()->create();
        $b = Client::factory()->create();
        $this->payment($a, '2026-01-01', '2026-01-31');
        $this->payment($a, '2026-02-01', '2026-02-28');
        $this->payment($b, '2026-03-01', '2026-03-31', '4000.00');
        $this->payment($b, '2026-03-15', '2026-04-14');            // overlaps previous
        $this->payment($b, '2026-05-01', '2026-04-01');            // end before start
        $this->payment($b, '2026-06-01', '2026-06-30', '0.00');    // zero amount
        $deleted = $this->payment($a, '2026-07-01', '2026-07-31');
        $deleted->delete();

        $before = $this->snapshot();

        $this->artisan('memberships:backfill-legacy')
            ->expectsOutputToContain('Dry run only')
            ->assertSuccessful();

        $this->assertSame(0, Membership::count());
        $this->assertSame($before, $this->snapshot());

        $report = app(LegacyBackfill::class)->analyse();
        $this->assertSame(7, $report['total']);
        $this->assertSame(1, $report['deleted']);
        $this->assertCount(2, $report['invalid']);
        $this->assertCount(2, $report['ambiguous']);
        $this->assertCount(2, $report['eligible']);
        $this->assertSame(1000000, $report['totals']['eligible_cents']);
        // Non-deleted: 5000 + 5000 + 4000 + 5000 + 5000 + 0
        $this->assertSame(2400000, $report['totals']['all_active_cents']);
    }

    public function test_execute_creates_legacy_memberships_and_preserves_payments(): void
    {
        $client = Client::factory()->create();
        $p1 = $this->payment($client, '2026-01-01', '2026-01-31', '5000.00');
        $p2 = $this->payment($client, '2026-02-01', '2026-02-28', '4500.50');
        $dupA = $this->payment($client, '2026-03-01', '2026-03-31');
        $dupB = $this->payment($client, '2026-03-01', '2026-03-31');

        $before = $this->snapshot();

        $this->artisan('memberships:backfill-legacy --execute')
            ->expectsOutputToContain('Created 2 legacy membership(s)')
            ->expectsOutputToContain('Reconciliation OK')
            ->assertSuccessful();

        // Every original column is unchanged; only membership_id was added.
        $this->assertSame($before, $this->snapshot());

        $m1 = $p1->fresh()->membership;
        $this->assertNotNull($m1);
        $this->assertSame(Membership::SOURCE_LEGACY, $m1->source);
        $this->assertNull($m1->membership_plan_id);
        $this->assertNull($m1->duration_unit);
        $this->assertSame(LegacyBackfill::LEGACY_PLAN_NAME, $m1->plan_name);
        $this->assertSame('2026-01-01', $m1->start_date->format('Y-m-d'));
        $this->assertSame('2026-01-31', $m1->end_date->format('Y-m-d'));
        $this->assertSame('5000.00', $m1->agreed_price);
        $this->assertSame((int) $p1->created_by, (int) $m1->created_by);

        $this->assertSame('4500.50', $p2->fresh()->membership->agreed_price);
        $this->assertNull($dupA->fresh()->membership_id, 'Duplicates are left for review.');
        $this->assertNull($dupB->fresh()->membership_id);
    }

    public function test_backfill_is_idempotent(): void
    {
        $client = Client::factory()->create();
        $this->payment($client, '2026-01-01', '2026-01-31');
        $this->payment($client, '2026-02-01', '2026-02-28');

        $this->artisan('memberships:backfill-legacy --execute')->assertSuccessful();
        $this->artisan('memberships:backfill-legacy --execute')
            ->expectsOutputToContain('Created 0 legacy membership(s)')
            ->assertSuccessful();

        $this->assertSame(2, Membership::count());
        $report = app(LegacyBackfill::class)->analyse();
        $this->assertSame(2, $report['already_linked']);
        $this->assertCount(0, $report['eligible']);
        $this->assertSame(1000000, $report['totals']['linked_cents']);
    }

    public function test_payments_overlapping_a_new_membership_are_reported(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->period('2026-01-10', '2026-02-09')->create(['client_id' => $client->id]);
        $p = $this->payment($client, '2026-01-01', '2026-01-31');

        $report = app(LegacyBackfill::class)->analyse();

        $this->assertCount(1, $report['ambiguous']);
        $this->assertStringContainsString('existing membership', $report['ambiguous'][0]['reason']);

        $this->artisan('memberships:backfill-legacy --execute')->assertSuccessful();
        $this->assertNull($p->fresh()->membership_id);
    }
}
