<?php

namespace Database\Seeders;

use App\Actions\Memberships\PurchaseMembership;
use App\Actions\Routines\SaveRoutineExercise;
use App\Actions\Trainers\AssignTrainer;
use App\Actions\TrainingGroups\AddGroupMember;
use App\Actions\TrainingGroups\AssignGroupTrainer;
use App\Actions\TrainingPlans\PlanWorkouts;
use App\Actions\TrainingSessions\ScheduleSessions;
use App\Actions\WorkoutLogs\SaveGroupWorkoutLogs;
use App\Actions\WorkoutLogs\SaveWorkoutLog;
use App\Enums\ClientStatus;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\ClientNote;
use App\Models\Exercise;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Routine;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Sample data for a staging or local site, so staff can try every screen:
 * clients with assessment history, memberships in every state (active,
 * expiring, expired, renewed), trainers, a training group, routines, plans,
 * scheduled and logged sessions, and other income / expenses.
 *
 *     php artisan db:seed --class=DemoDataSeeder --force
 *
 * Never part of DatabaseSeeder and refused in production. Runs once: it stops
 * if the demo trainers already exist. Writes go through the same actions as
 * the screens, as the first active admin, so every business rule applies and
 * the audit log shows who "created" the data. No Faker (not installed with
 * --no-dev): names and figures are fixed, dates are relative to today.
 */
class DemoDataSeeder extends Seeder
{
    /** Marks the demo data: when this user exists the seeder has already run. */
    public const MARKER_EMAIL = 'andre.trainer@example.com';

    /** name, gender (F/M), parish, town, height (in), starting weight (lb), body fat %, gaining muscle */
    private const CLIENTS = [
        ['Tanisha Williams', 'F', 'St. Andrew', 'Half Way Tree', 64, 182, 34, false],
        ['Damion Reid', 'M', 'Kingston', 'Cross Roads', 70, 214, 27, false],
        ['Kerry-Ann Thompson', 'F', 'St. Catherine', 'Portmore', 63, 168, 32, false],
        ['Omar Clarke', 'M', 'St. Andrew', 'Papine', 72, 176, 16, true],
        ['Shantel Brown', 'F', 'St. Catherine', 'Spanish Town', 66, 201, 37, false],
        ['Rohan Campbell', 'M', 'Clarendon', 'May Pen', 69, 189, 22, false],
        ['Natalie Grant', 'F', 'St. Andrew', 'Constant Spring', 65, 151, 28, true],
        ['Kemar Lewis', 'M', 'Kingston', 'Allman Town', 71, 228, 29, false],
        ['Simone Henry', 'F', 'Manchester', 'Mandeville', 62, 159, 31, false],
        ['Andrew Morgan', 'M', 'St. Andrew', 'Mona', 73, 195, 19, true],
        ['Latoya Johnson', 'F', 'St. Catherine', 'Old Harbour', 67, 176, 30, false],
        ['Jermaine Edwards', 'M', 'St. James', 'Montego Bay', 68, 205, 25, false],
        ['Kimberley Walker', 'F', 'St. Andrew', 'Barbican', 64, 147, 26, true],
        ['Dwight Robinson', 'M', 'Kingston', 'Rae Town', 70, 181, 21, false],
        ['Sasha-Gaye Bailey', 'F', 'St. Thomas', 'Morant Bay', 65, 193, 35, false],
        ['Marlon Francis', 'M', 'St. Catherine', 'Linstead', 71, 172, 17, true],
        ['Alicia Stewart', 'F', 'St. Andrew', 'Liguanea', 63, 162, 29, false],
        ['Ricardo Hall', 'M', 'St. Ann', 'Ocho Rios', 69, 198, 24, false],
        ['Monique Gordon', 'F', 'St. Andrew', 'Red Hills', 66, 185, 33, false],
        ['Garfield Allen', 'M', 'Kingston', 'Downtown', 72, 216, 26, false],
        ['Tamara Spence', 'F', 'Portland', 'Port Antonio', 64, 155, 27, true],
        ['Courtney Wright', 'M', 'St. Andrew', 'Stony Hill', 70, 187, 20, false],
        ['Nadine Palmer', 'F', 'Westmoreland', 'Savanna-la-Mar', 65, 170, 31, false],
        ['Kevin Graham', 'M', 'St. Catherine', 'Bog Walk', 71, 203, 23, false],
    ];

    /** Clients (by index) made inactive at the end, after their history is written. */
    private const INACTIVE = [22, 23];

    private const NOTES = [
        'Prefers early morning sessions before work.',
        'Old knee injury (left). Avoid deep lunges; box squats are fine.',
        'Goal: lose 20 lb before the family wedding in the summer.',
        'Asked about the meal plan. Referred to the nutrition handout.',
        'Very consistent. Ready to increase weights next block.',
        'Missed two weeks travelling for work; restarted at lighter loads.',
    ];

    private User $admin;

    private CarbonImmutable $today;

    /** @var array<string, int> */
    private array $exerciseIds = [];

    private int $methodIndex = 0;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoDataSeeder adds sample clients and payments and must not run in production.');
        }

        if (User::where('email', self::MARKER_EMAIL)->exists()) {
            $this->command?->warn('Demo data is already present (' . self::MARKER_EMAIL . ' exists): nothing added.');

            return;
        }

        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'Admin'))
            ->where('is_active', true)->orderBy('id')->first();
        if (! $admin) {
            throw new \RuntimeException('No active admin user. Run "php artisan db:seed --force" first.');
        }

        $this->admin = $admin;
        $this->today = BusinessDate::today();
        $this->exerciseIds = Exercise::pluck('id', 'name')->all();

        // created_by / audit history are filled from the logged-in user.
        Auth::setUser($admin);

        $passwords = [];

        try {
            DB::transaction(function () use (&$passwords) {
                $plans = $this->membershipPlans();
                $clients = $this->clients();

                foreach ($clients as $i => $client) {
                    $this->memberships($client, $i, $plans);
                    $this->assessments($client, $i);
                    if ($i % 4 === 0) {
                        $this->note($client, self::NOTES[intdiv($i, 4) % count(self::NOTES)]);
                    }
                }

                [$andre, $shanice, $passwords] = $this->trainers();

                foreach (array_slice($clients, 0, 8) as $client) {
                    app(AssignTrainer::class)->handle($client, $andre, $this->today->subDays(30));
                }

                $group = $this->group($shanice, array_slice($clients, 8, 6));
                [$fullBody, $circuit] = $this->routines($andre, $shanice);

                $this->individualPlan($clients[0], $andre, $fullBody, 'Strength foundations', 28, '06:00', '07:00');
                $this->individualPlan($clients[3], $andre, $fullBody, 'Lean muscle block', 26, '17:00', '18:00');
                $this->groupPlan($group, $shanice, $circuit);

                $this->finance();

                foreach (self::INACTIVE as $i) {
                    $clients[$i]->forceFill([
                        'status' => ClientStatus::Inactive,
                        'status_changed_at' => now(),
                        'status_changed_by' => $this->admin->id,
                        'inactive_reason' => 'Moved overseas',
                    ])->save();
                }
            });
        } finally {
            Auth::forgetUser();
        }

        $this->command?->info('Demo data added: ' . count(self::CLIENTS) . ' clients, memberships, assessments, trainers, a group, routines, plans, sessions, workout logs and finance entries.');
        foreach ($passwords as $email => $password) {
            $this->command?->warn("Demo trainer login (shown once): {$email} / {$password}");
        }
    }

    /** @return array<string, MembershipPlan> */
    private function membershipPlans(): array
    {
        $definitions = [
            'monthly' => ['Monthly', 'month', 1, '6000.00', 7, 'Unlimited gym access for one month.'],
            'quarterly' => ['Quarterly', 'month', 3, '16500.00', 7, 'Three months of unlimited access at a saving.'],
            'weekly' => ['Weekly', 'week', 1, '2000.00', 2, 'One week of unlimited access.'],
            'day' => ['Day pass', 'day', 1, '500.00', 0, 'Single visit.'],
        ];

        $plans = [];
        foreach ($definitions as $key => [$name, $unit, $value, $price, $warn, $description]) {
            $plan = MembershipPlan::where('name', $name)->where('is_active', true)->first();
            if (! $plan) {
                $plan = new MembershipPlan();
                $plan->forceFill([
                    'name' => MembershipPlan::where('name', $name)->exists() ? "{$name} (demo)" : $name,
                    'description' => $description,
                    'duration_unit' => $unit,
                    'duration_value' => $value,
                    'price' => $price,
                    'expiry_warning_days' => $warn,
                    'is_active' => true,
                ])->save();
            }
            $plans[$key] = $plan;
        }

        return $plans;
    }

    /** @return list<Client> */
    private function clients(): array
    {
        $bodyTypes = ['endomorph', 'mesomorph', 'ecotomorph'];
        $areas = [['Core', 'Legs'], ['Arms', 'Chest'], ['Glutes', 'Legs'], ['Back', 'Shoulders'], ['Core', 'Glutes', 'Arms']];
        $streets = ['Hope Road', 'Mannings Hill Road', 'Molynes Road', 'Waterloo Road', 'Old Hope Road', 'Main Street', 'Church Street', 'Marcus Garvey Drive'];

        $clients = [];
        foreach (self::CLIENTS as $i => [$name, $gender, $parish, $town, , , , $gaining]) {
            $client = new Client();
            $client->forceFill([
                'name' => $name,
                // Well before the oldest demo membership (about 75 days back).
                'start_date' => $this->today->subDays(80 + $i * 7)->format('Y-m-d'),
                'telephone' => sprintf('876-555-%04d', 1100 + $i * 7),
                'dob' => $this->today->subYears(19 + ($i * 3) % 38)->subDays($i * 11)->format('Y-m-d'),
                'email' => $i % 3 === 2 ? null : Str::slug($name, '.') . '@example.com',
                'emergency_contact_name' => ($gender === 'F' ? 'Paul ' : 'Marcia ') . Str::after($name, ' '),
                'emergency_contact_number' => sprintf('876-555-%04d', 2100 + $i * 7),
                'street' => (10 + $i * 3) . ' ' . $streets[$i % count($streets)],
                'town' => $town,
                'parish' => $parish,
                'is_on_diet_plan' => $i % 3 === 0,
                'diet_plan_description' => $i % 3 === 0 ? 'Low-carb plan from the nutritionist, 1,800 kcal a day.' : null,
                'body_type' => $bodyTypes[$i % 3],
                'workout_plan' => $gaining ? 'Strength and hypertrophy, 4 days a week.' : 'Fat loss: circuits and cardio 3 days, strength 2 days.',
                'target_areas' => implode(',', $areas[$i % count($areas)]),
                'personal_training' => $i < 8 ? 'Personal training twice a week with Andre.' : '',
            ])->save();
            $clients[] = $client;
        }

        return $clients;
    }

    /** Memberships in every state, through the real purchase action. */
    private function memberships(Client $client, int $i, array $plans): void
    {
        $t = $this->today;

        match ($i % 8) {
            0 => $this->purchase($client, $plans['monthly'], $t->subDays(10)),
            1 => $this->purchase($client, $plans['monthly'], $t->subMonthNoOverflow()->addDays(4)),   // ends within the warning window
            2 => $this->purchase($client, $plans['monthly'], $t->subMonthsNoOverflow(2)->subDays(10)), // expired, not renewed
            3 => $this->purchase(
                $client,
                $plans['monthly'],
                $this->purchase($client, $plans['monthly'], $t->subMonthNoOverflow()->subDays(12))->end_date->addDay(),
                Membership::SOURCE_RENEWAL
            ),
            4 => $this->purchase($client, $plans['quarterly'], $t->subDays(30)),
            5 => $this->purchase($client, $plans['weekly'], $t->subDays(2)),
            6 => null, // never bought one
            7 => $this->purchase($client, $plans['monthly'], $t->subDays(20)),
        };

        if ($i % 6 === 5) {
            $this->purchase($client, $plans['day'], $t->subDays(70 + $i));
        }
    }

    private function purchase(Client $client, MembershipPlan $plan, CarbonImmutable $start, string $source = Membership::SOURCE_PURCHASE): Membership
    {
        $methods = ['cash', 'card', 'bank_transfer', 'cash'];
        $method = $methods[$this->methodIndex++ % count($methods)];

        return app(PurchaseMembership::class)->handle($this->admin, $client, $plan->id, [
            'start_date' => $start->format('Y-m-d'),
            'end_date' => null,
            'agreed_price' => null,
            'override_reason' => null,
            'amount_received' => (string) $plan->price,
            'date_paid' => min($start, $this->today)->format('Y-m-d'),
            'method' => $method,
            'reference' => $method === 'cash' ? null : 'TXN-' . strtoupper(Str::random(6)),
            'notes' => null,
            'idempotency_key' => (string) Str::uuid(),
        ], $source);
    }

    /** An initial assessment on the start date, then one about every month. */
    private function assessments(Client $client, int $i): void
    {
        [, $gender, , , $height, $weight, $fat, $gaining] = self::CLIENTS[$i];
        $start = CarbonImmutable::parse($client->start_date);
        $count = min(5, intdiv($start->diffInDays($this->today), 30));

        for ($n = 0; $n <= $count; $n++) {
            $w = $gaining ? $weight + 1.2 * $n : $weight - 1.8 * $n - ($n > 2 ? 0.6 : 0);
            $bodyFat = $gaining ? $fat - 0.3 * $n : $fat - 0.7 * $n;
            $waist = ($gender === 'F' ? 30 : 34) + ($weight - 150) / 12 - ($gaining ? 0.1 : 0.4) * $n;

            $assessment = new BodyAssessment();
            $assessment->forceFill([
                'client_id' => $client->id,
                'assessed_on' => $start->addDays(30 * $n)->format('Y-m-d'),
                'is_initial' => $n === 0,
                'weight' => round($w, 1),
                'bmi' => round($w / ($height * $height) * 703, 1),
                'body_fat' => round($bodyFat, 1),
                'muscle' => round($w * (1 - $bodyFat / 100) * 0.52 + ($gaining ? 0.6 * $n : 0), 1),
                'bone' => round($w * 0.04, 1),
                'water' => round(65 - $bodyFat * 0.45, 1),
                'waist' => round($waist, 1),
                'thigh' => round($waist * 0.72, 1),
                'arm' => round(($gender === 'F' ? 11 : 13) + ($weight - 150) / 40 + ($gaining ? 0.15 * $n : -0.1 * $n), 1),
                'bust' => $gender === 'F' ? round($waist + 8.5, 1) : null,
                'notes' => $n === 0 ? 'Starting measurements.' : null,
            ])->save();
        }
    }

    private function note(Client $client, string $body): void
    {
        $note = new ClientNote();
        $note->forceFill(['client_id' => $client->id, 'body' => $body])->save();
    }

    /** @return array{0: TrainerProfile, 1: TrainerProfile, 2: array<string, string>} */
    private function trainers(): array
    {
        $role = Role::findOrCreate(TrainerProfile::ROLE, 'web');
        $passwords = [];
        $profiles = [];

        foreach ([
            [self::MARKER_EMAIL, 'Andre Campbell', '876-555-0101', 'Strength training, weight loss', 'Certified personal trainer with eight years on the gym floor.'],
            ['shanice.trainer@example.com', 'Shanice Brown', '876-555-0102', 'Bootcamp, HIIT, group classes', 'Runs the Saturday bootcamp and the conditioning classes.'],
        ] as [$email, $name, $phone, $specialties, $bio]) {
            $password = Str::password(16, symbols: false);

            $user = new User();
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_active' => true,
            ])->save();
            $user->assignRole($role);

            $profile = new TrainerProfile();
            $profile->forceFill([
                'user_id' => $user->id,
                'phone' => $phone,
                'specialties' => $specialties,
                'bio' => $bio,
                'started_on' => $this->today->subYear()->format('Y-m-d'),
                'is_active' => true,
            ])->save();

            $passwords[$email] = $password;
            $profiles[] = $profile;
        }

        return [$profiles[0], $profiles[1], $passwords];
    }

    /** @param list<Client> $members */
    private function group(TrainerProfile $trainer, array $members): TrainingGroup
    {
        $group = new TrainingGroup();
        $group->forceFill([
            'name' => TrainingGroup::where('name', 'Saturday Bootcamp')->exists() ? 'Saturday Bootcamp (demo)' : 'Saturday Bootcamp',
            'description' => 'High-energy circuit class every Saturday morning.',
            'capacity' => 12,
            'is_active' => true,
        ])->save();

        app(AssignGroupTrainer::class)->handle($group, $trainer, $this->today->subDays(60));
        foreach ($members as $client) {
            app(AddGroupMember::class)->handle($group, $client, $this->today->subDays(45));
        }

        return $group;
    }

    /** @return array{0: Routine, 1: Routine} */
    private function routines(TrainerProfile $andre, TrainerProfile $shanice): array
    {
        // exercise => list of [reps, weight lb, seconds, metres] per set
        $fullBody = $this->routine($andre, 'Full Body Strength', 'Beginner full-body session, three rounds.', [
            'Goblet Squat' => array_fill(0, 3, [12, 35, null, null]),
            'Push-up' => array_fill(0, 3, [12, null, null, null]),
            'One-arm Dumbbell Row' => array_fill(0, 3, [10, 30, null, null]),
            'Glute Bridge' => array_fill(0, 3, [15, null, null, null]),
            'Plank' => array_fill(0, 3, [null, null, 45, null]),
        ]);

        $circuit = $this->routine($shanice, 'Bootcamp Circuit', 'Work 40 seconds, rest 20, three rounds.', [
            'Jumping Jacks' => array_fill(0, 3, [30, null, null, null]),
            'Kettlebell Swing' => array_fill(0, 3, [15, 25, null, null]),
            'Mountain Climber' => array_fill(0, 3, [null, null, 30, null]),
            'Squat Jump' => array_fill(0, 3, [10, null, null, null]),
            'Treadmill Run' => [[null, null, 600, 1600]],
        ]);

        return [$fullBody, $circuit];
    }

    private function routine(TrainerProfile $owner, string $name, string $description, array $exercises): Routine
    {
        $routine = new Routine();
        $routine->forceFill([
            'owner_id' => $owner->user_id,
            'name' => $name,
            'description' => $description,
            'is_active' => true,
        ])->save();

        foreach ($exercises as $exercise => $sets) {
            if (! isset($this->exerciseIds[$exercise])) {
                continue; // starter exercise renamed or removed on this site
            }
            app(SaveRoutineExercise::class)->handle($routine, null, [
                'exercise_id' => $this->exerciseIds[$exercise],
                'rest_seconds' => 60,
                'notes' => null,
                'sets' => array_map(fn ($s) => [
                    'target_reps' => $s[0],
                    'target_weight' => $s[1],
                    'target_duration_seconds' => $s[2],
                    'target_distance_m' => $s[3],
                ], $sets),
            ]);
        }

        return $routine;
    }

    /** A client plan with weekly sessions: past ones logged, the rest still scheduled. */
    private function individualPlan(Client $client, TrainerProfile $trainer, Routine $routine, string $name, int $daysAgo, string $from, string $to): void
    {
        $plan = new TrainingPlan();
        $plan->forceFill([
            'client_id' => $client->id,
            'name' => $name,
            'starts_on' => $this->today->subDays($daysAgo),
            'ends_on' => $this->today->addDays(56),
            'notes' => 'Two sessions a week: one with the trainer, one on their own.',
        ])->save();

        $workout = app(PlanWorkouts::class)->add($plan, 'Full body', $routine);
        $this->schedule($plan, $workout, $trainer, $this->today->subDays($daysAgo - 7), 7, $from, $to);

        foreach ($this->pastSessions($plan) as $n => $session) {
            app(SaveWorkoutLog::class)->handle($client, null, $this->logHeader($plan, $workout, $session), $this->logExercises($workout, $n, true), $session);
        }
    }

    /** The group's plan with weekly Saturday-style sessions; past ones logged for the members present. */
    private function groupPlan(TrainingGroup $group, TrainerProfile $trainer, Routine $routine): void
    {
        $plan = new TrainingPlan();
        $plan->forceFill([
            'training_group_id' => $group->id,
            'name' => 'Bootcamp block',
            'starts_on' => $this->today->subDays(35),
            'ends_on' => $this->today->addDays(49),
            'notes' => 'Same circuit each week; add rounds as the group gets fitter.',
        ])->save();

        $workout = app(PlanWorkouts::class)->add($plan, 'Circuit', $routine);
        $this->schedule($plan, $workout, $trainer, $this->today->subDays(26), 7, '07:00', '08:00');

        $memberIds = $group->currentMembers()->pluck('client_id')->all();
        foreach ($this->pastSessions($plan) as $n => $session) {
            // One member misses each session, in turn.
            $present = array_values(array_filter($memberIds, fn ($id, $k) => $k !== $n % count($memberIds), ARRAY_FILTER_USE_BOTH));
            $members = [];
            foreach ($present as $clientId) {
                $members[$clientId] = ['notes' => null, 'exercises' => $this->logExercises($workout, $n, false)];
            }
            app(SaveGroupWorkoutLogs::class)->handle($this->logHeader($plan, $workout, $session), $members, $session);
        }
    }

    private function schedule(TrainingPlan $plan, TrainingPlanWorkout $workout, TrainerProfile $trainer, CarbonImmutable $first, int $weeks, string $from, string $to): void
    {
        $minutes = (strtotime($to) - strtotime($from)) / 60;

        app(ScheduleSessions::class)->handle($plan, ScheduleSessions::dates($plan, $first, $weeks), [
            'training_plan_workout_id' => $workout->id,
            'trainer_profile_id' => $trainer->id,
            'start_time' => $from,
            'end_time' => $to,
            'duration_minutes' => (int) $minutes,
            'notes' => null,
        ]);
    }

    /** @return list<TrainingSession> */
    private function pastSessions(TrainingPlan $plan): array
    {
        return $plan->sessions()
            ->where('session_date', '<', $this->today->format('Y-m-d'))
            ->orderBy('session_date')
            ->get()
            ->all();
    }

    private function logHeader(TrainingPlan $plan, TrainingPlanWorkout $workout, TrainingSession $session): array
    {
        return [
            'performed_on' => $session->session_date,
            'name' => $workout->name,
            'notes' => null,
            'training_plan_id' => $plan->id,
            'training_plan_workout_id' => $workout->id,
        ];
    }

    /** Actual sets from the plan targets, improving a little each week. */
    private function logExercises(TrainingPlanWorkout $workout, int $week, bool $withDone): array
    {
        $rows = [];
        foreach ($workout->exercises()->with('sets')->get() as $exercise) {
            $sets = [];
            foreach ($exercise->sets as $k => $target) {
                $lastSetShort = $week === 0 && $k === $exercise->sets->count() - 1;
                $set = [
                    'reps' => $target->target_reps === null ? null : max(1, $target->target_reps - ($lastSetShort ? 2 : 0)),
                    'weight' => $target->target_weight === null ? null : $target->target_weight + 5 * $week,
                    'duration_seconds' => $target->target_duration_seconds === null ? null : $target->target_duration_seconds + 5 * $week,
                    'distance_m' => $target->target_distance_m,
                    'target_reps' => $target->target_reps,
                    'target_weight' => $target->target_weight,
                    'target_duration_seconds' => $target->target_duration_seconds,
                    'target_distance_m' => $target->target_distance_m,
                ];
                if ($withDone) {
                    $set['is_completed'] = ! $lastSetShort;
                }
                $sets[] = $set;
            }
            $rows[] = [
                'exercise_id' => $exercise->exercise_id,
                'training_plan_exercise_id' => $exercise->id,
                'notes' => null,
                'sets' => $sets,
            ];
        }

        return $rows;
    }

    /** Other income and expenses for this month and the two before it. */
    private function finance(): void
    {
        $entries = [
            // type, category, day of month, amount, method, party, description
            ['expense', 'Rent', 1, '120000.00', 'bank_transfer', 'Hope Plaza Ltd', 'Monthly rent'],
            ['expense', 'Utilities', 10, '28500.00', 'bank_transfer', 'JPS', 'Electricity'],
            ['expense', 'Internet and phone', 12, '9500.00', 'card', 'Flow', 'Internet and phone line'],
            ['expense', 'Cleaning and supplies', 15, '6200.00', 'cash', 'Hi-Lo', 'Cleaning supplies and paper towels'],
            ['expense', 'Trainer pay', 28, '45000.00', 'bank_transfer', 'Andre Campbell', 'Trainer pay'],
            ['income', 'Personal training', 8, '8000.00', 'cash', null, 'Personal training package (4 sessions)'],
            ['income', 'Personal training', 22, '8000.00', 'card', null, 'Personal training package (4 sessions)'],
            ['income', 'Product sales', 18, '3500.00', 'cash', null, 'Water and protein bars'],
        ];

        $categories = FinanceCategory::all()->keyBy(fn ($c) => $c->type->value . '|' . $c->name);

        for ($m = 2; $m >= 0; $m--) {
            $month = $this->today->startOfMonth()->subMonths($m);
            foreach ($entries as $e => [$type, $category, $day, $amount, $method, $party, $description]) {
                $date = $month->setDay(min($day, $month->daysInMonth));
                $found = $categories->get($type . '|' . $category);
                if ($date->gt($this->today) || ! $found) {
                    continue;
                }

                $transaction = new FinanceTransaction();
                $transaction->forceFill([
                    'type' => $found->type,
                    'finance_category_id' => $found->id,
                    'occurred_on' => $date->format('Y-m-d'),
                    // Utilities vary a little from month to month.
                    'amount' => $category === 'Utilities' ? number_format((float) $amount + 1350 * $m, 2, '.', '') : $amount,
                    'method' => $method,
                    'party' => $party,
                    'reference' => $method === 'cash' ? null : 'REF-' . $month->format('ym') . '-' . ($e + 1),
                    'description' => $description,
                    'notes' => null,
                ])->save();
            }
        }
    }
}
