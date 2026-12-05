<?php

namespace Tests\Feature;

use App\Enums\FinanceType;
use App\Models\Exercise;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\TrainerProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reports and Exercise Catalogue redesign (Stitch part 5, C101, R63). */
class ReportsCatalogueRedesignTest extends TestCase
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

    public function test_report_pills_show_only_reports_the_user_may_open(): void
    {
        $this->actingAs($this->userWithPermissions('view reports', 'view finance summary'))
            ->get('/reports/financial')->assertOk()
            ->assertSee('Currency: JMD')
            ->assertDontSee('aria-label="Reports"', false);

        $this->actingAs($this->userWithPermissions('view reports', 'view finance summary', 'view memberships'))
            ->get('/reports/financial')->assertOk()
            ->assertSee('aria-label="Reports"', false)
            ->assertSee('active" href="' . route('reports.financial') . '"', false)
            ->assertSee(route('reports.memberships'), false)
            ->assertDontSee(route('reports.training'), false);
    }

    public function test_financial_report_shows_category_shares_and_short_phone_amounts(): void
    {
        $category = FinanceCategory::factory()->create(['type' => FinanceType::Expense, 'name' => 'Premises']);
        FinanceTransaction::factory()->create([
            'type' => FinanceType::Expense, 'finance_category_id' => $category->id,
            'occurred_on' => '2026-12-01', 'description' => 'Rent', 'amount' => '150000.00',
        ]);

        $this->actingAs($this->userWithPermissions('view reports', 'view finance summary'))
            ->get('/reports/financial')->assertOk()
            ->assertSee('Premises')->assertSee('(100%)')
            ->assertSee('$150,000.00')->assertSee('$150k')
            ->assertSee('Out $150k');
    }

    public function test_training_report_lists_each_trainer_for_phones(): void
    {
        $coach = User::factory()->create(['name' => 'Coach Cole']);
        TrainerProfile::factory()->create(['user_id' => $coach->id]);

        $this->actingAs($this->userWithPermissions('view reports', 'view trainers'))
            ->get('/reports/training')->assertOk()
            ->assertSee('Coach Cole')
            ->assertSee('0 clients · 0 groups')
            ->assertSee('0 logs recorded · 0 clients logged');
    }

    public function test_exercise_catalogue_header_count_and_manage_actions(): void
    {
        Exercise::factory()->create(['name' => 'Aaa Test Press']); // sorts first, so it is on page 1
        $active = Exercise::where('is_active', true)->count();

        $this->actingAs($this->userWithPermissions('view exercises'))->get('/exercises')->assertOk()
            ->assertSee($active . ' ' . ($active === 1 ? 'exercise' : 'exercises') . ' · Active library')
            ->assertSee('Aaa Test Press')
            ->assertDontSee('Deactivate')->assertDontSee('Categories &amp; equipment', false);

        $this->actingAs($this->userWithPermissions('view exercises', 'manage exercises'))->get('/exercises')->assertOk()
            ->assertSee('Deactivate')->assertSee('Categories &amp; equipment', false);
    }
}
