<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Finance\Summary;
use App\Models\Client;
use App\Models\Membership;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Support\BusinessDate;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Dashboard and Financial Summary redesign (Stitch part 3, C98–C99, R61). */
class DashboardFinanceRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // 10:00 in Jamaica.
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_greeting_counts_todays_sessions_and_marks_the_next_one(): void
    {
        $manager = $this->userWithPermissions('view clients', 'view training groups', 'view training sessions');
        $plan = TrainingPlan::factory()->create(['client_id' => Client::factory()->create()->id]);
        $today = BusinessDate::today();
        TrainingSession::factory()->at('08:00', '09:00')->create(['training_plan_id' => $plan->id, 'session_date' => $today]);
        $later = TrainingSession::factory()->at('12:00', '13:00')->create(['training_plan_id' => $plan->id, 'session_date' => $today]);
        TrainingSession::factory()->at('17:00', '18:00')->create(['training_plan_id' => $plan->id, 'session_date' => $today->addDay()]);

        $this->actingAs($manager)->get('/')->assertOk()
            ->assertSee('2 sessions scheduled today')
            ->assertSee('Next up');

        Livewire::actingAs($manager)->test(Dashboard::class)
            ->assertViewHas('cards', fn ($cards) => $cards['schedule']['nextId'] === $later->id && $cards['schedule']['count'] === 2);
    }

    public function test_extra_quick_actions_move_under_more(): void
    {
        $this->actingAs($this->userWithPermissions('add clients', 'add expenses'))->get('/')->assertOk()
            ->assertSee('Add client')->assertSee('Record expense')
            ->assertDontSee('More quick actions');

        $this->actingAs($this->adminUser())->get('/')->assertOk()
            ->assertSee('More quick actions')
            ->assertSeeInOrder(['Add client', 'Sell membership', 'Record expense', 'More', 'View clients', 'Schedule', 'Record other income']);
    }

    public function test_renew_button_follows_permission_and_ends_today_is_flagged(): void
    {
        $client = Client::factory()->create(['name' => 'Today Tia']);
        Membership::factory()->create([
            'client_id' => $client->id, 'plan_name' => 'Day Pass',
            'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'warn_from_date' => '2026-12-10',
        ]);
        $renewUrl = route('memberships.renew', ['client' => $client->id]);

        $this->actingAs($this->userWithPermissions('view memberships'))->get('/')->assertOk()
            ->assertSee('Today Tia')->assertSee('Day Pass · ends today')
            ->assertDontSee($renewUrl, false);

        $this->actingAs($this->userWithPermissions('view memberships', 'renew memberships'))->get('/')->assertOk()
            ->assertSee($renewUrl, false);
    }

    public function test_finance_header_buttons_and_section_pills_follow_permissions(): void
    {
        $this->actingAs($this->userWithPermissions('view finance summary'))->get('/finance')->assertOk()
            ->assertSee('Currency: JMD')
            ->assertDontSee('Record expense')->assertDontSee('Record income')
            ->assertDontSee('Finance sections');

        $this->actingAs($this->userWithPermissions('view finance summary', 'view expenses', 'add expenses'))->get('/finance')->assertOk()
            ->assertSee('Record expense')->assertDontSee('Record income')
            ->assertSee('Finance sections')->assertDontSee('/finance/categories');

        $this->actingAs($this->userWithPermissions('view finance summary', 'add expenses'))->get('/finance')->assertOk()
            ->assertDontSee('Record expense');

        $this->actingAs($this->adminUser())->get('/finance')->assertOk()
            ->assertSee('Record expense')->assertSee('Record income')->assertSee('/finance/categories');
    }

    public function test_last_six_months_period_and_current_month_badge(): void
    {
        Livewire::actingAs($this->userWithPermissions('view finance summary'))
            ->test(Summary::class)
            ->assertSee('Current')
            ->set('period', 'last_6_months')
            ->assertViewHas('periodStart', fn ($d) => $d->format('Y-m-d') === '2026-07-01')
            ->assertViewHas('periodEnd', fn ($d) => $d->format('Y-m-d') === '2026-12-31');
    }

    public function test_compact_money_format(): void
    {
        $this->assertSame('$950', Money::formatCompactCents(95000));
        $this->assertSame('$25.7k', Money::formatCompactCents(2570000));
        $this->assertSame('$150k', Money::formatCompactCents(15000000));
        $this->assertSame('−$124.3k', Money::formatCompactCents(-12430000));
        $this->assertSame('$999.9k', Money::formatCompactCents(99999999));
        $this->assertSame('$1.2M', Money::formatCompactCents(123456789));
        $this->assertSame('$0', Money::formatCompactCents(0));
    }
}
