<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('queues.view') || $user->can('registrations.view') || $user->can('medical-records.view');
    }

    public function view(User $user, Visit $visit): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('registrations.create');
    }

    public function update(User $user, Visit $visit): bool
    {
        return $user->can('queues.manage') || $user->can('medical-records.update');
    }

    public function delete(User $user, Visit $visit): bool
    {
        return $user->hasRole('admin');
    }
}