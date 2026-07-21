<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\SessionDuration;
use App\Models\User;

class SessionDurationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, SessionDuration $sessionDuration): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, SessionDuration $sessionDuration): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, SessionDuration $sessionDuration): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user, SessionDuration $sessionDuration): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, SessionDuration $sessionDuration): bool
    {
        return $this->manage($user);
    }

    public function reorder(User $user): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can(PermissionName::ManageReferenceData->value);
    }
}
