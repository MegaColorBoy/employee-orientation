<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\OperationalRecipient;
use App\Models\User;

class OperationalRecipientPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, OperationalRecipient $recipient): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, OperationalRecipient $recipient): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, OperationalRecipient $recipient): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user, OperationalRecipient $recipient): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, OperationalRecipient $recipient): bool
    {
        return false;
    }

    private function manage(User $user): bool
    {
        return $user->hasRole(UserRoleName::SuperAdmin->value)
            && $user->can(PermissionName::ManageOperationalRecipients->value);
    }
}
