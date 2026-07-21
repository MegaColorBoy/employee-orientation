<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, Department $department): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Department $department): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Department $department): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user, Department $department): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, Department $department): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can(PermissionName::ManageDepartments->value);
    }
}
