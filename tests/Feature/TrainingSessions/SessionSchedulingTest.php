<?php

namespace Tests\Feature\TrainingSessions;

use App\Livewire\TrainingSession\PlanSessions;
use App\Models\Client;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Scheduling against a plan (C50–C52, R40). */
class SessionSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private TrainerProfile $trainer;
    private TrainingPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->userWithPermissions('view clients', 'view training groups', 'view training sessions', 'manage training sessions');
        $this->trainer = TrainerProfile::factory()->create(['user_id' => $this->user->id]);
        $this->plan = TrainingPlan::factory()->create(['starts_on' => BusinessDate::today()]);
    }

    private function day(int $offset): string
    {
        return BusinessDate::today()->addDays($offset)->format('Y-m-d');
    }

    private function card(?TrainingPlan $plan = null)
    {
        return Livewire::actingAs($this->user)->test(PlanSessions::class, ['plan' => $plan ?? $this->plan]);
    }

    private function fill($test, array $values = [])
    {
        $values += ['sessionDate' => $this->day(1), 'startTime' => '09:00', 'duration' => '60'];
        foreach ($values as $key => $value) {
            $test->set($key, $value);
        }

        return $test;
    }

    public function test_schedules_a_session_with_defaults(): void
    {
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $this->plan->id, 'name' => 'Day A']);

        $test = $this->card()->call('openScheduleModal')
            ->assertSet('trainerId', (string) $this->trainer->id)
            ->assertSet('sessionDate', $this->day(0));
        $this->fill($test, ['workoutId' => (string) $workout->id, 'notes' => ' Bring water '])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('training-plans.show', ['plan' => $this->plan->id]));

        $session = TrainingSession::sole();
        $this->assertSame($this->day(1), $session->session_date->format('Y-m-d'));
        $this->assertSame(['09:00', '10:00', 60], [$session->start_time, $session->end_time, $session->duration_minutes]);
        $this->assertSame($workout->id, $session->training_plan_workout_id);
        $this->assertSame('Bring water', $session->notes);
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $session->status);
        $this->assertNull($session->series_id);
    }

    public function test_weekly_repeat_stops_at_plan_end(): void
    {
        $this->plan->forceFill(['ends_on' => BusinessDate::today()->addDays(10)])->save();

        $this->fill($this->card()->call('openScheduleModal'), ['repeatWeeks' => '4'])
            ->call('save')->assertHasNoErrors();

        $sessions = TrainingSession::orderBy('session_date')->get();
        $this->assertSame([$this->day(1), $this->day(8)], $sessions->map(fn ($s) => $s->session_date->format('Y-m-d'))->all());
        $this->assertNotNull($sessions[0]->series_id);
        $this->assertSame($sessions[0]->series_id, $sessions[1]->series_id);
        $this->assertStringContainsString('2 skipped', session('success'));
    }

    public function test_validation(): void
    {
        $this->plan->forceFill(['starts_on' => BusinessDate::today()->addDays(2), 'ends_on' => BusinessDate::today()->addDays(30)])->save();
        $otherWorkout = TrainingPlanWorkout::factory()->create();
        $inactive = TrainerProfile::factory()->create(['is_active' => false]);

        $cases = [
            [['sessionDate' => $this->day(1)], 'sessionDate'],   // before the plan starts
            [['sessionDate' => $this->day(31)], 'sessionDate'],  // after the plan ends
            [['startTime' => '9am'], 'startTime'],
            [['duration' => '10'], 'duration'],
            [['duration' => '500'], 'duration'],
            [['startTime' => '23:30', 'duration' => '60', 'sessionDate' => $this->day(3)], 'duration'], // past midnight
            [['trainerId' => (string) $inactive->id, 'sessionDate' => $this->day(3)], 'trainerId'],
            [['workoutId' => (string) $otherWorkout->id, 'sessionDate' => $this->day(3)], 'workoutId'],
            [['repeatWeeks' => '27', 'sessionDate' => $this->day(3)], 'repeatWeeks'],
        ];
        foreach ($cases as [$values, $error]) {
            $this->fill($this->card()->call('openScheduleModal'), $values)->call('save')->assertHasErrors($error);
        }

        $this->assertSame(0, TrainingSession::count());
    }

    public function test_trainer_overlap_warns_then_saves_anyway(): void
    {
        TrainingSession::factory()->at('08:30', '09:30')->create(['trainer_profile_id' => $this->trainer->id, 'session_date' => $this->day(1)]);
        TrainingSession::factory()->at('10:00', '11:00')->create(['trainer_profile_id' => $this->trainer->id, 'session_date' => $this->day(1)]); // touches, no clash
        TrainingSession::factory()->at('09:00', '10:00')->create([
            'trainer_profile_id' => $this->trainer->id, 'session_date' => $this->day(1), 'status' => TrainingSession::STATUS_CANCELLED,
        ]);

        $test = $this->fill($this->card()->call('openScheduleModal'))->call('save')
            ->assertHasNoErrors()
            ->assertNoRedirect();
        $overlaps = $test->get('overlaps');
        $this->assertCount(1, $overlaps);
        $this->assertStringContainsString('08:30–09:30', $overlaps[0]);
        $this->assertStringContainsString('is already booked', $overlaps[0]);
        $this->assertSame(3, TrainingSession::count());

        $test->call('saveAnyway')->assertRedirect();
        $this->assertSame(4, TrainingSession::count());
    }

    public function test_completed_sessions_still_occupy_their_slot(): void
    {
        $done = TrainingSession::factory()->at('09:00', '10:00')->create([
            'training_plan_id' => $this->plan->id, 'trainer_profile_id' => $this->trainer->id,
            'session_date' => $this->day(0), 'status' => TrainingSession::STATUS_COMPLETED,
        ]);

        $this->assertCount(1, $this->fill($this->card()->call('openScheduleModal'), ['sessionDate' => $this->day(0)])->call('save')->get('overlaps'));
        $this->assertFalse($done->isChangeable());
        $this->card()->call('openScheduleModal', $done->id)->assertHasErrors('sessions');

        $week = Livewire::actingAs($this->adminUser())->test(\App\Livewire\Schedule\Week::class);
        $this->assertSame([$done->id], $week->viewData('sessions')->flatten()->pluck('id')->all());
    }

    public function test_client_and_group_overlaps(): void
    {
        $client = $this->plan->client;
        $group = TrainingGroup::factory()->create(['name' => 'Evening crew']);
        TrainingGroupMember::factory()->create(['training_group_id' => $group->id, 'client_id' => $client->id]);
        $groupPlan = TrainingPlan::factory()->forGroup($group)->create(['starts_on' => BusinessDate::today()]);

        // A group session at the same time clashes with the member's individual session.
        TrainingSession::factory()->at('09:30', '10:30')->create(['training_plan_id' => $groupPlan->id, 'session_date' => $this->day(1)]);

        $overlaps = $this->fill($this->card()->call('openScheduleModal'))->call('save')->get('overlaps');
        $this->assertCount(1, $overlaps);
        $this->assertStringContainsString('Evening crew', $overlaps[0]);

        // And the other way round: scheduling the group finds the member's individual session.
        TrainingSession::factory()->at('17:00', '18:00')->create(['training_plan_id' => $this->plan->id, 'session_date' => $this->day(2)]);
        $overlaps = $this->fill($this->card($groupPlan)->call('openScheduleModal'), ['sessionDate' => $this->day(2), 'startTime' => '17:30'])
            ->call('save')->get('overlaps');
        $this->assertCount(1, $overlaps);
        $this->assertStringContainsString($client->name, $overlaps[0]);
    }

    public function test_reschedule_and_cancel(): void
    {
        $session = TrainingSession::factory()->create([
            'training_plan_id' => $this->plan->id, 'trainer_profile_id' => $this->trainer->id, 'session_date' => $this->day(1),
        ]);

        // Rescheduling ignores the session's own slot.
        $this->card()->call('openScheduleModal', $session->id)
            ->assertSet('startTime', '09:00')
            ->set('startTime', '09:30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('overlaps', [])
            ->assertRedirect();
        $this->assertSame(['09:30', '10:30'], [$session->fresh()->start_time, $session->fresh()->end_time]);
        $this->assertSame(1, TrainingSession::count());

        $this->card()->call('startCancel', $session->id)
            ->set('cancelReason', 'Client unwell')
            ->call('cancel')
            ->assertHasNoErrors();
        $session->refresh();
        $this->assertTrue($session->isCancelled());
        $this->assertSame('Client unwell', $session->cancel_reason);
        $this->assertSame($this->user->id, (int) $session->cancelled_by);

        // Cancelled and past sessions can't be changed.
        $this->card()->call('openScheduleModal', $session->id)->assertHasErrors('sessions');
        $past = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => $this->day(-1)]);
        $this->card()->call('openScheduleModal', $past->id)->assertHasErrors('sessions');
    }

    public function test_sessions_of_another_plan_are_unreachable(): void
    {
        $other = TrainingSession::factory()->create();

        $this->assertThrows(fn () => $this->card()->call('openScheduleModal', $other->id), ModelNotFoundException::class);
        $this->assertThrows(fn () => $this->card()->call('startCancel', $other->id), ModelNotFoundException::class);
        $this->assertFalse($other->fresh()->isCancelled());
    }
}
