<?php

namespace Tests\Feature\Progress;

use App\Livewire\Progress\ClientProgress;
use App\Livewire\Progress\GroupProgress;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Models\WorkoutLogSet;
use App\Support\BusinessDate;
use App\Support\Progress\AssessmentProgress;
use App\Support\Progress\ExerciseProgress;
use App\Support\Progress\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Fitness progress reporting (C62–C65, R47, R48). */
class ProgressReportTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;
    private Exercise $squat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = Client::factory()->create(['name' => 'Ann Ames']);
        $this->squat = Exercise::factory()->create(['name' => 'Back squat']);
    }

    private function day(int $daysAgo): string
    {
        return BusinessDate::today()->subDays($daysAgo)->format('Y-m-d');
    }

    private function assess(int $daysAgo, array $values, ?Client $client = null): BodyAssessment
    {
        return BodyAssessment::factory()->create($values + ['client_id' => ($client ?? $this->client)->id, 'assessed_on' => $this->day($daysAgo),
            'weight' => null, 'waist' => null, 'arm' => null]);
    }

    /** @param list<array{0: ?int, 1: ?string, 2?: ?int, 3?: ?string}> $sets reps, weight, target reps, target weight */
    private function log(int $daysAgo, array $sets, ?Client $client = null, ?Exercise $exercise = null): WorkoutLog
    {
        $log = WorkoutLog::factory()->create(['client_id' => ($client ?? $this->client)->id, 'performed_on' => $this->day($daysAgo)]);
        $row = new WorkoutLogExercise();
        $row->forceFill(['workout_log_id' => $log->id, 'exercise_id' => ($exercise ?? $this->squat)->id, 'position' => 1])->save();
        foreach ($sets as $n => $set) {
            (new WorkoutLogSet())->forceFill([
                'workout_log_exercise_id' => $row->id, 'set_number' => $n + 1,
                'reps' => $set[0], 'weight' => $set[1], 'target_reps' => $set[2] ?? null, 'target_weight' => $set[3] ?? null,
            ])->save();
        }

        return $log;
    }

    public function test_assessment_summary_uses_first_and_latest_in_the_period(): void
    {
        $this->assess(200, ['weight' => '210.00']); // outside 90 days
        $this->assess(60, ['weight' => '200.50', 'waist' => '34.00']);
        $this->assess(30, ['body_fat' => '28.00']);
        $this->assess(5, ['weight' => '195.25']);

        $summary = AssessmentProgress::summary(AssessmentProgress::inPeriod($this->client, Period::start('90')));

        $this->assertSame(['weight', 'body_fat', 'waist'], array_keys($summary));
        $this->assertSame(['200.50', '195.25', '-5.25'], [$summary['weight']['first'], $summary['weight']['latest'], $summary['weight']['change']]);
        $this->assertNull($summary['waist']['change']); // one value only
        $this->assertSame('210.00', AssessmentProgress::summary(AssessmentProgress::inPeriod($this->client, null))['weight']['first']);

        $this->assertSame('−5.25', AssessmentProgress::display('-5.25', true));
        $this->assertSame('+0.5', AssessmentProgress::display('0.50', true));
        $this->assertSame('0', AssessmentProgress::display('0.00', true));
        $this->assertSame('-0.05', AssessmentProgress::fromHundredths(-5));
    }

    public function test_exercise_rows_best_set_volume_and_targets(): void
    {
        $this->log(20, [[10, '100.00', 10, '100.00'], [8, '110.00', 10, '110.00']]);
        $this->log(10, [[12, '105.50', 10, '100.00'], [5, null]]);
        $this->log(400, [[1, '300.00']]); // outside the period
        WorkoutLog::factory()->create(['client_id' => $this->client->id]); // no squat
        $this->log(3, [[20, '500.00']])->delete(); // deleted
        $this->log(3, [[20, '500.00']], Client::factory()->create()); // someone else

        $rows = ExerciseProgress::rows($this->client, $this->squat, Period::start('90'));

        $this->assertCount(2, $rows);
        $this->assertSame(
            [2, '110.00', 10, '1880.00', 1, 2],
            [$rows[0]['sets'], $rows[0]['best_weight'], $rows[0]['best_reps'], $rows[0]['volume'], $rows[0]['targets_met'], $rows[0]['targets_set']]
        );
        $this->assertSame(['105.50', 12, '1266.00', 1, 1], [$rows[1]['best_weight'], $rows[1]['best_reps'], $rows[1]['volume'], $rows[1]['targets_met'], $rows[1]['targets_set']]);

        $choices = ExerciseProgress::choices($this->client, Period::start('90'));
        $this->assertSame([[$this->squat->id, 2]], $choices->map(fn ($c) => [$c->exercise->id, $c->workouts])->all());
    }

    public function test_client_page_sections_follow_permissions(): void
    {
        $this->assess(30, ['weight' => '200.00']);
        $this->assess(2, ['weight' => '198.00']);
        $this->log(2, [[10, '100.00']]);
        $url = route('clients.progress', ['client' => $this->client->id]);

        $both = $this->userWithPermissions('view clients', 'view progress reports', 'view workout logs');
        $this->actingAs($both)->get($url)->assertOk()
            ->assertSee('Progress: Ann Ames')->assertSee('Body assessments')->assertSee('−2')->assertSee('Workouts')->assertSee('Back squat');

        $assessOnly = $this->userWithPermissions('view clients', 'view progress reports');
        $this->actingAs($assessOnly)->get($url)->assertOk()->assertSee('Body assessments')->assertDontSee('Back squat');

        $logsOnly = $this->userWithPermissions('view clients', 'view workout logs');
        $this->actingAs($logsOnly)->get($url)->assertOk()->assertDontSee('Body assessments')->assertSee('Back squat');

        $this->actingAs($this->userWithPermissions('view clients'))->get($url)->assertForbidden();
        $this->actingAs($this->userWithPermissions('view assigned clients', 'view workout logs'))->get($url)->assertForbidden();

        // Profile button only with access.
        $this->actingAs($logsOnly)->get(route('clients.show', ['client' => $this->client->id]))->assertSee($url, false);
        $this->actingAs($this->userWithPermissions('view clients'))->get(route('clients.show', ['client' => $this->client->id]))->assertDontSee($url, false);
    }

    /** Stitch part 9 layout (C106, R67): back arrow, phone tiles and lists, tables still print. */
    public function test_client_page_redesign_layout(): void
    {
        $this->assess(30, ['weight' => '201.80', 'body_fat' => '30.30']);
        $this->assess(2, ['weight' => '191.10', 'body_fat' => '28.20']);
        $log = $this->log(2, [[14, '35.00', 12, '35.00'], [12, '35.00', 12, '35.00']]);
        $url = route('clients.progress', ['client' => $this->client->id]);
        $both = $this->userWithPermissions('view clients', 'view progress reports', 'view workout logs');

        $this->actingAs($both)->get($url)->assertOk()
            ->assertSee(route('clients.show', ['client' => $this->client->id]), false)
            ->assertSee('bx-arrow-back', false)
            ->assertDontSee('Back to client')
            // Phone tiles: weight and body fat changes with units, workouts count.
            ->assertSeeInOrder(['Weight', '−10.7 lb', 'Body fat', '−2.1%', 'Workouts', '1'])
            // Phone measurement line and chart heading.
            ->assertSee('201.8 → 191.1')
            ->assertSee('201.8 lb → 191.1 lb')
            // Workouts header and phone workout line.
            ->assertSee('1 workout logged')
            ->assertSee('2 sets · Heaviest 35 lb · Most reps: 14')
            ->assertSee('2 of 2')
            ->assertSee(route('workout-logs.show', ['log' => $log->id]), false)
            // Phone lists are not printed; the tables print.
            ->assertSee('list-group list-group-flush d-md-none d-print-none', false)
            ->assertSee('table-responsive d-none d-md-block d-print-block', false);

        // Without assessment rights there are no measurement tiles, only the workouts count.
        $this->actingAs($this->userWithPermissions('view clients', 'view workout logs'))->get($url)->assertOk()
            ->assertDontSee('−10.7 lb')->assertSee('1 workout logged');
    }

    public function test_period_and_selection_filters(): void
    {
        $user = $this->userWithPermissions('view clients', 'view progress reports', 'view workout logs');
        $press = Exercise::factory()->create(['name' => 'Bench press']);
        $this->log(200, [[10, '50.00']], null, $press);
        $this->log(10, [[10, '100.00']]);
        $this->log(5, [[10, '105.00']]);
        $this->assess(200, ['weight' => '210.00', 'waist' => '36.00']);
        $this->assess(20, ['weight' => '200.00']);

        Livewire::withQueryParams(['range' => 'bogus'])->actingAs($user)->test(ClientProgress::class, ['client' => $this->client])
            ->assertSet('range', '90')
            ->assertSet('metric', 'weight')
            ->assertSet('exercise', (string) $this->squat->id)
            ->assertDontSee('Bench press')
            ->set('range', 'all')
            ->assertSee('Bench press')
            ->assertSee('210')
            ->set('exercise', (string) $press->id)
            ->assertSee('50')
            ->set('metric', 'waist')
            ->assertSet('metric', 'waist')
            ->set('metric', 'nonsense')
            ->assertSet('metric', 'weight');
    }

    public function test_group_page(): void
    {
        $trainer = $this->userWithPermissions('view assigned clients', 'view workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $trainer->id]);
        $group = TrainingGroup::factory()->create(['name' => 'Bootcamp']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $group->id, 'trainer_profile_id' => $profile->id]);
        $ben = Client::factory()->create(['name' => 'Ben Bell']);
        $former = Client::factory()->create(['name' => 'Dan Former']);
        TrainingGroupMember::factory()->create(['training_group_id' => $group->id, 'client_id' => $this->client->id]);
        TrainingGroupMember::factory()->create(['training_group_id' => $group->id, 'client_id' => $ben->id]);
        TrainingGroupMember::factory()->left()->create(['training_group_id' => $group->id, 'client_id' => $former->id]);
        $this->log(5, [[10, '100.00']]);
        $this->log(3, [[10, '100.00']]);
        $this->assess(40, ['weight' => '200.00']);
        $this->assess(1, ['weight' => '196.50']);
        $url = route('training-groups.progress', ['group' => $group->id]);

        // Trainer: workouts only (no assessment permission), members of the group they lead.
        $this->actingAs($trainer)->get($url)->assertOk()
            ->assertSee('Group progress: Bootcamp')->assertSee('Ann Ames')->assertSee('Ben Bell')->assertDontSee('Dan Former')
            ->assertDontSee('Weight (lb)')
            ->assertSee(route('clients.progress', ['client' => $this->client->id, 'range' => '90']), false);

        $manager = $this->userWithPermissions('view training groups', 'view clients', 'view progress reports', 'view workout logs');
        Livewire::actingAs($manager)->test(GroupProgress::class, ['group' => $group])
            ->assertSee('Weight (lb)')->assertSee('200 → 196.5')->assertSee('(−3.5)')
            ->set('range', '30')->assertSee('196.5')->assertSee('(one value)');

        $this->actingAs($this->userWithPermissions('view assigned clients', 'view workout logs'))->get($url)->assertForbidden();
        $this->actingAs($this->userWithPermissions('view training groups'))->get($url)->assertForbidden();
        $this->actingAs($trainer)->get(route('training-groups.show', ['group' => $group->id]))->assertSee($url, false);
    }
}
