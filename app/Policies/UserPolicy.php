<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole('Admin') || $authUser->hasRole('Manager');
    }

    public function view(User $authUser, User $user): bool
    {
        return $authUser->hasRole('Admin') || $authUser->hasRole('Manager');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole('Admin');
    }

    public function update(User $authUser, User $user): bool
    {
        if ($authUser->hasRole('Admin')) {
            return true;
        }

        return $authUser->hasRole('user') && $authUser->id === $user->id;
    }

    public function delete(User $authUser, User $user): bool
    {
        return $authUser->hasRole('Admin');
    }
}
