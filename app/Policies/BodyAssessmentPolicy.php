<?php

namespace App\Policies;

use App\Models\BodyAssessment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Assessments reuse the progress report permissions (decisions R16) so roles
 * keep their current access after the switch to body_assessments.
 */
class BodyAssessmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view progress reports');
    }

    public function create(User $user): bool
    {
        return $user->can('add progress reports');
    }

    public function update(User $user, BodyAssessment $assessment): bool
    {
        return $user->can('edit progress reports');
    }

    public function delete(User $user, BodyAssessment $assessment): bool
    {
        return $user->can('delete progress reports');
    }
}
