<?php

namespace App\Providers;

use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\ClientNote;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\Exercise;
use App\Policies\ExercisePolicy;
use App\Models\Routine;
use App\Policies\RoutinePolicy;
use App\Models\TrainingPlan;
use App\Policies\TrainingPlanPolicy;
use App\Models\TrainingSession;
use App\Policies\TrainingSessionPolicy;
use App\Models\WorkoutLog;
use App\Policies\WorkoutLogPolicy;
use App\Policies\TrainingGroupPolicy;
use App\Policies\ClientTrainerAssignmentPolicy;
use App\Policies\TrainerProfilePolicy;
use App\Models\PaymentRecord;
use App\Models\ProgressReport;
use App\Models\User;
use App\Policies\BodyAssessmentPolicy;
use App\Policies\ClientNotePolicy;
use App\Policies\ClientPolicy;
use App\Policies\FinanceCategoryPolicy;
use App\Policies\FinanceTransactionPolicy;
use App\Policies\MembershipPlanPolicy;
use App\Policies\MembershipPolicy;
use App\Policies\PaymentRecordPolicy;
use App\Policies\ProgressReportPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Client::class => ClientPolicy::class,
        ProgressReport::class => ProgressReportPolicy::class,
        PaymentRecord::class => PaymentRecordPolicy::class,
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        MembershipPlan::class => MembershipPlanPolicy::class,
        Membership::class => MembershipPolicy::class,
        BodyAssessment::class => BodyAssessmentPolicy::class,
        ClientNote::class => ClientNotePolicy::class,
        FinanceCategory::class => FinanceCategoryPolicy::class,
        FinanceTransaction::class => FinanceTransactionPolicy::class,
        TrainerProfile::class => TrainerProfilePolicy::class,
        ClientTrainerAssignment::class => ClientTrainerAssignmentPolicy::class,
        TrainingGroup::class => TrainingGroupPolicy::class,
        Exercise::class => ExercisePolicy::class,
        Routine::class => RoutinePolicy::class,
        TrainingPlan::class => TrainingPlanPolicy::class,
        TrainingSession::class => TrainingSessionPolicy::class,
        WorkoutLog::class => WorkoutLogPolicy::class,
        \App\Models\ClientMessage::class => \App\Policies\ClientMessagePolicy::class,
        \App\Models\AuditLog::class => \App\Policies\AuditLogPolicy::class,
        \App\Models\Setting::class => \App\Policies\SettingPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Administrators can do everything. Integrity rules that must hold
        // even for admins (record belongs to the client, the Admin role can't
        // be renamed, you can't disable yourself) live in the components.
        Gate::before(function (User $user) {
            return $user->isAdmin() ? true : null;
        });

        // Gym performance reports (C68, R49): "view reports" plus access to the
        // underlying area. Not model-bound, so plain abilities.
        Gate::define('view-financial-report', fn (User $user) => $user->can('view reports') && $user->can('view finance summary'));
        Gate::define('view-membership-report', fn (User $user) => $user->can('view reports') && $user->can('view memberships'));
        Gate::define('view-training-report', fn (User $user) => $user->can('view reports') && $user->can('view trainers'));
    }
}
