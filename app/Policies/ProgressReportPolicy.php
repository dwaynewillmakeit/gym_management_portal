<?php

namespace App\Policies;

use App\Models\ProgressReport;
use App\Models\User;

class ProgressReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view progress reports');
    }

    public function create(User $user): bool
    {
        return $user->can('add progress reports');
    }

    public function update(User $user, ProgressReport $progressReport): bool
    {
        return $user->can('edit progress reports');
    }

    public function delete(User $user, ProgressReport $progressReport): bool
    {
        return $user->can('delete progress reports');
    }
}
