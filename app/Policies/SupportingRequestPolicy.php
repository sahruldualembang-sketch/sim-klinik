<?php

namespace App\Policies;

use App\Models\SupportingRequest;
use App\Models\User;

class SupportingRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('supporting.view');
    }

    public function view(User $user, SupportingRequest $request): bool
    {
        return $user->can('supporting.view');
    }

    public function create(User $user): bool
    {
        return $user->can('supporting.create');
    }

    public function verify(User $user, SupportingRequest $request): bool
    {
        return $user->can('supporting.verify');
    }
}