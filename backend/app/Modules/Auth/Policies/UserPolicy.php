<?php

namespace App\Modules\Auth\Policies;

use App\Modules\Auth\Models\User;

class UserPolicy
{
    public function view(?User $actor, User $user): bool
    {
        return $actor && ($actor->id === $user->id || $actor->hasRole('admin'));
    }

    public function update(?User $actor, User $user): bool
    {
        return $actor && $actor->id === $user->id;
    }
}
