<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VitalSign;

class VitalSignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vitals.view') || $user->can('medical-records.view');
    }

    public function view(User $user, VitalSign $vitalSign): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('vitals.create');
    }
}