<?php

namespace Tests\Feature\Reports;

use App\Livewire\Reports\Financial;
use App\Livewire\Reports\Memberships;
use App\Livewire\Reports\Training;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\MembershipRefund;
use App\Models\PaymentRecord;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Support\Reports\Csv;
use App\Support\Reports\FinancialReport;
use App\Support\Reports\MembershipReport;
use App\Support\Reports\ReportPeriod;
use App\Support\Reports\TrainingReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GymReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sold(array $attrs, string $paidOn, string $amount = '5000.00', ?string $method = 'cash'): Membership
    {
        $m = Membership::factory()->create($attrs + ['agreed_price' => $amount]);
        PaymentRecord::factory()->create([
            'client_id' => $m->client_id, 'membership_id' => $m->id, 'amount' => $amount, 'date_paid' => $paidOn,
            'period_start' => $m->start_date->format('Y-m-d'), 'period_end' => $m->end_date->format('Y-m-d'), 'method' => $method,
        ]);

        return $m;
    }

    private function refund(Membership $m, string $amount, string $on, string $method = 'cash'): void
    {
        (new MembershipRefund())->forceFill([
            'membership_id' => $m->id, 'payment_record_id' => $m->payment->id, 'client_id' => $m->client_id,
            'amount' => $amount, 'refunded_on' => $on, 'method' => $method,
        ])->save();
    }

    private function csv($component): string
    {
        $download = $component->effects['download'] ?? null;
        $this->assertNotNull($download, 'A file was downloaded.');

        return base64_decode($download['content']);
    }

    // ----- Periods -----

    public function test_periods_resolve_on_the_business_date_and_reject_bad_custom_ranges(): void
    {
        $this->assertSame(['2026-12-01', '2026-12-31'], [ReportPeriod::resolve('this_month')->fromDate(), ReportPeriod::resolve('this_month')->toDate()]);
        $this->assertSame(['2026-11-01', '2026-11-30'], [ReportPeriod::resolve('last_month')->fromDate(), ReportPeriod::resolve('last_month')->toDate()]);
        $this->assertSame(['2026-10-01', '2026-12-31'], [ReportPeriod::resolve('this_quarter')->fromDate(), ReportPeriod::resolve('this_quarter')->toDate()]);
        $this->assertSame(['2026-01-01', '2026-12-31'], [ReportPeriod::resolve('last_12_months')->fromDate(), ReportPeriod::resolve('last_12_months')->toDate()]);
        $this->assertSame('2026-12-01', ReportPeriod::resolve('nonsense')->fromDate());

        $custom = ReportPeriod::resolve('custom', '2026-10-15', '2026-12-05');
        $this->assertNull($custom->error);
        $this->assertSame(['2026-10-15', '2026-10-31'], [$custom->months()[0]['from']->format('Y-m-d'), $custom->months()[0]['to']->format('Y-m-d')]);
        $this->assertCount(3, $custom->months());
        $this->assertSame('2026-12-05', $custom->lastElapsedDay()->format('Y-m-d'));
        $this->assertSame('2026-12-10', ReportPeriod::resolve('this_month')->lastElapsedDay()->format('Y-m-d'));

        foreach ([['2026-12-05', '2026-12-01'], ['bad', '2026-12-01'], ['2020-01-01', '2026-12-01']] as [$from, $to]) {
            $p = ReportPeriod::resolve('custom', $from, $to);
            $this->assertNotNull($p->error);
            $this->assertSame('2026-12-01', $p->fromDate());
        }

        // Jamaica is UTC−5: the business day starts at 05:00 UTC.
        $this->assertSame('2026-12-01 05:00:00', ReportPeriod::resolve('this_month')->utcBounds()[0]->format('Y-m-d H:i:s'));
    }

    // ----- Financial -----

    public function test_financial_report_nets_refunds_by_plan_and_method(): void
    {
        $gold = $this->sold(['plan_name' => 'Gold'], '2026-12-02', '8000.00', 'card');
        $this->sold(['plan_name' => 'Gold'], '2026-12-03', '8000.00', 'cash');
        $this->sold(['plan_name' => 'Basic'], '2026-12-04', '3000.00', null);
        $this->sold(['plan_name' => 'Basic'], '2026-11-30', '3000.00');                      // outside
        $this->refund($gold, '2000.00', '2026-12-08', 'card');
        $old = $this->sold(['plan_name' => 'Basic'], '2026-11-02', '3000.00');
        $this->refund($old, '500.00', '2026-12-09');                                          // November sale refunded in December
        FinanceTransaction::factory()->create(['finance_category_id' => FinanceCategory::factory()->create()->id, 'occurred_on' => '2026-12-05', 'amount' => '4000.00']);

        $r = FinancialReport::build(ReportPeriod::resolve('this_month'));
        $this->assertSame(1900000, $r['totals']['membershipGrossCents']);
        $this->assertSame(250000, $r['totals']['refundCents']);
        $this->assertSame(1650000 - 400000, $r['totals']['netCents']);

        $byPlan = collect($r['byPlan'])->keyBy('name');
        $this->assertSame([2, 1600000, 200000, 1400000], array_values(collect($byPlan['Gold'])->only(['payments', 'grossCents', 'refundCents', 'netCents'])->all()));
        $this->assertSame([1, 300000, 50000, 250000], array_values(collect($byPlan['Basic'])->only(['payments', 'grossCents', 'refundCents', 'netCents'])->all()));

        $byMethod = collect($r['byMethod'])->keyBy('name');
        $this->assertSame(600000, $byMethod['Card']['netCents']);
        $this->assertSame(750000, $byMethod['Cash']['netCents']);
        $this->assertSame(300000, $byMethod['Not recorded']['grossCents']);

        $q = ReportPeriod::resolve('this_quarter');
        $monthly = FinancialReport::build($q)['monthly'];
        $this->assertSame(['2026-10', '2026-11', '2026-12'], array_map(fn ($m) => $m['month']->format('Y-m'), $monthly));
        $this->assertSame(600000, $monthly[1]['membershipGrossCents']);
    }

    public function test_financial_page_and_csv(): void
    {
        $user = $this->userWithPermissions('view reports', 'view finance summary');
        $gold = $this->sold(['plan_name' => '=Gold'], '2026-12-02', '8000.00');
        $this->refund($gold, '1000.00', '2026-12-03');

        $this->actingAs($user)->get(route('reports.financial'))
            ->assertOk()->assertSee('Financial Report')->assertSee('$8,000.00')->assertSee('−$1,000.00')->assertSee('=Gold');

        $component = Livewire::actingAs($user)->test(Financial::class)->call('exportCsv');
        $component->assertFileDownloaded('financial-report-2026-12-01-to-2026-12-31.csv');
        $csv = $this->csv($component);
        $this->assertStringContainsString('2026-12,8000.00,1000.00,0.00,7000.00,0.00,7000.00', $csv);
        $this->assertStringContainsString("'=Gold,1,8000.00,1000.00,7000.00", $csv, 'Formula-like text is neutralised.');
    }

    public function test_csv_cells_keep_numbers_and_escape_formulas(): void
    {
        $this->assertSame('-12.50', Csv::amount(-1250));
        $this->assertSame('-12.50', Csv::cell('-12.50'));
        $this->assertSame("'-cmd", Csv::cell('-cmd'));
        $this->assertSame("'@SUM(A1)", Csv::cell('@SUM(A1)'));
        $this->assertSame('Gold', Csv::cell('Gold'));
        $this->assertSame('', Csv::cell(null));
    }

    // ----- Memberships -----

    public function test_membership_report_counts_sales_cancellations_and_renewals(): void
    {
        $this->sold(['plan_name' => 'Monthly', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31'], '2026-12-02');
        $cancelled = $this->sold(['plan_name' => 'Monthly'], '2026-12-04');
        $cancelled->forceFill(['cancelled_at' => '2026-12-06 14:00:00', 'cancellation_reason' => 'x'])->save();
        $this->sold(['plan_name' => 'Legacy', 'source' => Membership::SOURCE_LEGACY], '2026-12-03');
        $this->sold(['plan_name' => 'Monthly'], '2026-11-20');                                 // sold last month

        // Renewal rate: A renewed the next day, B didn't, C came back after the grace period.
        $a = Membership::factory()->period('2026-11-06', '2026-12-05')->create();
        $this->sold(['client_id' => $a->client_id, 'plan_name' => 'Quarterly', 'source' => Membership::SOURCE_RENEWAL, 'start_date' => '2026-12-06', 'end_date' => '2027-03-05'], '2026-12-05');
        Membership::factory()->period('2026-11-09', '2026-12-08')->create();
        $c = Membership::factory()->period('2026-11-03', '2026-12-02')->create();
        Membership::factory()->period('2026-12-20', '2027-01-19')->create(['client_id' => $c->client_id]);
        Membership::factory()->period('2026-11-01', '2026-12-04')->cancelled()->create();      // cancelled: not in the base

        $r = MembershipReport::build(ReportPeriod::resolve('this_month'));
        $this->assertSame(2, $r['purchases']);
        $this->assertSame(1, $r['renewals']);
        $this->assertSame(2, $r['cancellations'], 'Includes the factory-cancelled membership (cancelled today).');
        $this->assertSame(['ended' => 3, 'renewed' => 1, 'rate' => 33.3], $r['renewal']);
        $this->assertSame(Client::count(), $r['newClients']);
        $this->assertSame(14, $r['graceDays']);
        $this->assertSame(['Monthly' => 2, 'Quarterly' => 1], collect($r['byPlan'])->filter(fn ($p) => $p['sold'])->pluck('sold', 'name')->sortKeys()->all());

        $nov = MembershipReport::build(ReportPeriod::resolve('last_month'));
        $this->assertSame(1, $nov['purchases']);
        $this->assertSame(0, $nov['newClients']);
    }

    public function test_membership_page_hides_refund_amounts_without_payment_access_and_exports(): void
    {
        $m = $this->sold(['plan_name' => 'Monthly'], '2026-12-02');
        $this->refund($m, '1234.00', '2026-12-03');

        $user = $this->userWithPermissions('view reports', 'view memberships');
        $this->actingAs($user)->get(route('reports.memberships'))->assertOk()->assertSee('Membership Report')->assertDontSee('1,234.00');
        $csv = $this->csv(Livewire::actingAs($user)->test(Memberships::class)->call('exportCsv'));
        $this->assertStringContainsString('"New memberships sold",1', $csv);
        $this->assertStringNotContainsString('1234.00', $csv);

        $user->givePermissionTo('view payment records');
        $this->actingAs($user)->get(route('reports.memberships'))->assertSee('$1,234.00');
        $this->assertStringContainsString('"Refunded amount",1234.00', $this->csv(Livewire::actingAs($user)->test(Memberships::class)->call('exportCsv')));
    }

    // ----- Training -----

    public function test_training_report_counts_sessions_logs_and_assignments_per_trainer(): void
    {
        $alice = TrainerProfile::factory()->create(['user_id' => User::factory()->create(['name' => 'Alice Trainer'])->id]);
        TrainerProfile::factory()->inactive()->create(['user_id' => User::factory()->create(['name' => 'Idle Ian'])->id]);
        $bob = TrainerProfile::factory()->inactive()->create(['user_id' => User::factory()->create(['name' => 'Bob Former'])->id]);

        $session = fn (TrainerProfile $t, string $date, string $status) => TrainingSession::factory()->create(['trainer_profile_id' => $t->id, 'session_date' => $date, 'status' => $status]);
        $session($alice, '2026-12-03', TrainingSession::STATUS_COMPLETED);
        $session($alice, '2026-12-04', TrainingSession::STATUS_CANCELLED);
        $session($alice, '2026-12-05', TrainingSession::STATUS_SCHEDULED);   // past, not logged
        $session($alice, '2026-12-15', TrainingSession::STATUS_SCHEDULED);   // to come
        $session($alice, '2026-11-28', TrainingSession::STATUS_COMPLETED);   // outside
        $session($bob, '2026-12-02', TrainingSession::STATUS_COMPLETED);

        $client = Client::factory()->create();
        WorkoutLog::factory()->create(['client_id' => $client->id, 'performed_on' => '2026-12-03', 'created_by' => $alice->user_id]);
        WorkoutLog::factory()->create(['client_id' => $client->id, 'performed_on' => '2026-12-07', 'created_by' => $alice->user_id]);
        WorkoutLog::factory()->create(['performed_on' => '2026-12-08', 'created_by' => $alice->user_id]);
        WorkoutLog::factory()->create(['performed_on' => '2026-12-08', 'created_by' => User::factory()->create()->id]);
        WorkoutLog::factory()->create(['performed_on' => '2026-11-08', 'created_by' => $alice->user_id]);       // outside
        WorkoutLog::factory()->create(['performed_on' => '2026-12-08', 'created_by' => $alice->user_id])->delete(); // deleted

        ClientTrainerAssignment::factory()->count(2)->create(['trainer_profile_id' => $alice->id]);
        ClientTrainerAssignment::factory()->ended()->create(['trainer_profile_id' => $alice->id]);
        TrainingGroupTrainer::factory()->create(['trainer_profile_id' => $alice->id]);
        TrainingGroupTrainer::factory()->create(['trainer_profile_id' => $alice->id, 'training_group_id' => TrainingGroup::factory()->inactive()->create()->id]);

        $r = TrainingReport::build(ReportPeriod::resolve('this_month'));
        $this->assertSame(['Alice Trainer', 'Bob Former'], array_column($r['rows'], 'name'), 'Inactive trainers without activity are left out.');
        $a = $r['rows'][0];
        $this->assertSame([2, 1, 1, 1, 1, 1, 3, 2], [$a['clients'], $a['groups'], $a['completed'], $a['cancelled'], $a['missed'], $a['upcoming'], $a['logs'], $a['clientsLogged']]);
        $this->assertFalse($r['rows'][1]['active']);
        $this->assertSame(['completed' => 2, 'cancelled' => 1, 'missed' => 1, 'upcoming' => 1, 'logs' => 4, 'clientsLogged' => 3], $r['totals']);

        $user = $this->userWithPermissions('view reports', 'view trainers');
        $this->actingAs($user)->get(route('reports.training'))->assertOk()->assertSee('Alice Trainer')->assertSee('Inactive');
        $csv = $this->csv(Livewire::actingAs($user)->test(Training::class)->call('exportCsv'));
        $this->assertStringContainsString('"Alice Trainer",Active,2,1,1,1,1,1,3,2', $csv);
    }

    // ----- Access -----

    public function test_each_report_needs_view_reports_and_its_area_permission(): void
    {
        $routes = ['reports.financial' => 'view finance summary', 'reports.memberships' => 'view memberships', 'reports.training' => 'view trainers'];

        $reportsOnly = $this->userWithPermissions('view reports');
        foreach ($routes as $route => $area) {
            $this->actingAs($reportsOnly)->get(route($route))->assertForbidden();
            $areaOnly = $this->userWithPermissions($area);
            $this->actingAs($areaOnly)->get(route($route))->assertForbidden();
            $both = $this->userWithPermissions('view reports', $area);
            $this->actingAs($both)->get(route($route))->assertOk();
        }

        $finance = $this->userWithPermissions('view reports', 'view finance summary');
        $this->actingAs($finance)->get(route('reports.financial'))
            ->assertSee('href="' . url('/reports/financial') . '"', false)
            ->assertDontSee('/reports/memberships')->assertDontSee('/reports/training');
        Livewire::actingAs($finance)->test(Memberships::class)->assertForbidden();

        // Re-checked on every request: losing the permission blocks the next update and export.
        $component = Livewire::actingAs($finance)->test(Financial::class);
        $finance->revokePermissionTo('view reports');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $component->call('exportCsv')->assertForbidden();
    }

    public function test_admin_sees_the_reports_menu(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->get(route('reports.training'))->assertOk()
            ->assertSee('/reports/financial')->assertSee('/reports/memberships');
    }
}
