<?php

namespace Tests\Feature\Trainers;

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Client\All;
use App\Livewire\Schedule\Week;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Stitch part 10: trainer clients, schedule and change password (C108, R68). */
class TrainerScreensRedesignTest extends TestCase
{
    use RefreshDatabase;

    private const PILLS = 'aria-label="Trainer sections"';

    public function test_trainer_pills_show_only_for_staff_limited_to_their_clients(): void
    {
        $trainer = $this->userWithPermissions('view assigned clients', 'view training sessions');
        foreach (['dashboard', 'clients.all', 'schedule.week'] as $route) {
            $this->actingAs($trainer)->get(route($route))->assertOk()->assertSee(self::PILLS, false);
        }

        $manager = $this->userWithPermissions('view clients', 'view assigned clients', 'view training sessions');
        foreach (['dashboard', 'clients.all', 'schedule.week'] as $route) {
            $this->actingAs($manager)->get(route($route))->assertOk()->assertDontSee(self::PILLS, false);
        }
    }

    public function test_schedule_pill_needs_the_session_permission(): void
    {
        $html = Livewire::actingAs($this->userWithPermissions('view assigned clients'))->test(All::class)->html();

        $this->assertStringContainsString(self::PILLS, $html);
        $this->assertStringNotContainsString(route('schedule.week'), $html);
    }

    public function test_my_clients_shows_count_and_emergency_contact_for_assigned_clients_only(): void
    {
        $user = $this->userWithPermissions('view assigned clients');
        $profile = TrainerProfile::factory()->create(['user_id' => $user->id]);
        $mine = Client::factory()->create(['emergency_contact_name' => 'Sonia Reid', 'emergency_contact_number' => '876-555-0101']);
        Client::factory()->create(['emergency_contact_name' => 'Hidden Contact']);
        ClientTrainerAssignment::factory()->create(['client_id' => $mine->id, 'trainer_profile_id' => $profile->id]);

        Livewire::actingAs($user)->test(All::class)
            ->assertSee('My Clients')
            ->assertSee('1 active')
            ->assertSeeText('Emergency: Sonia Reid · 876-555-0101')
            ->assertDontSee('Hidden Contact');

        // The full client list keeps its cards without the emergency contact (C90).
        Livewire::actingAs($this->userWithPermissions('view clients'))->test(All::class)
            ->assertDontSee('My Clients')
            ->assertDontSee('Emergency:');
    }

    public function test_schedule_maps_each_day_to_the_next_day_with_sessions(): void
    {
        $monday = BusinessDate::today()->startOfWeek()->addWeek();
        $plan = TrainingPlan::factory()->create(['client_id' => Client::factory()->create()->id]);
        foreach ([1, 4] as $offset) {
            TrainingSession::factory()->create(['training_plan_id' => $plan->id, 'session_date' => $monday->addDays($offset)]);
        }
        $day = fn (int $offset) => $monday->addDays($offset)->format('Y-m-d');

        $week = Livewire::actingAs($this->userWithPermissions('view clients', 'view training sessions'))
            ->test(Week::class)->call('nextWeek')
            ->assertSee('Upcoming');

        $this->assertEquals([
            $day(0) => $day(1),
            $day(1) => $day(4),
            $day(2) => $day(4),
            $day(3) => $day(4),
        ], $week->viewData('nextDays'));
    }

    public function test_schedule_filter_button_counts_active_filters(): void
    {
        Livewire::actingAs($this->userWithPermissions('view clients', 'view training sessions'))->test(Week::class)
            ->assertViewHas('activeFilters', 0)
            ->set('showCancelled', true)
            ->assertViewHas('activeFilters', 1)
            ->assertSee('Filters (1)');
    }

    public function test_change_password_page_greets_the_user_and_confirms_the_change(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('change-password'))
            ->assertOk()
            ->assertSee('Change Your Password')
            ->assertSee('Show or hide new password');

        Livewire::actingAs($user)->test(ChangePassword::class)
            ->set('current_password', 'password')
            ->set('password', 'brand-new-password-1')
            ->set('password_confirmation', 'brand-new-password-1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('change-password'));
        $this->assertSame('Your password has been updated.', session('success'));
    }
}
