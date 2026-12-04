<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VisitProcedure;

class VisitProcedurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('procedures.view');
    }

    public function view(User $user, VisitProcedure $procedure): bool
    {
        return $user->can('procedures.view');
    }

    public function create(User $user): bool
    {
        return $user->can('procedures.create');
    }

    public function delete(User $user, VisitProcedure $procedure): bool
    {
        return $user->can('procedures.delete');
    }
}