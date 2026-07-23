<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Presenter;
use App\Models\User;

class PresenterPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, Presenter $presenter): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Presenter $presenter): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Presenter $presenter): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user, Presenter $presenter): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, Presenter $presenter): bool
    {
        return false;
    }

    private function manage(User $user): bool
    {
        return $user->can(PermissionName::ManageReferenceData->value);
    }
}
