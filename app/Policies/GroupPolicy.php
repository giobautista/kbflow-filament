<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage groups');
    }

    public function view(User $user, Group $group): bool
    {
        return $user->can('manage groups');
    }

    public function create(User $user): bool
    {
        return $user->can('manage groups');
    }

    public function update(User $user, Group $group): bool
    {
        return $user->can('manage groups');
    }

    public function delete(User $user, Group $group): bool
    {
        return $user->can('manage groups');
    }

    public function restore(User $user, Group $group): bool
    {
        return $user->can('manage groups');
    }

    public function forceDelete(User $user, Group $group): bool
    {
        return $user->can('manage groups');
    }
}
