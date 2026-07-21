<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function view(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target);
    }

    public function create(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function update(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target) && $user->isNot($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target)
            && $user->isNot($target)
            && ! $this->isLastActiveSuperAdministrator($target);
    }

    public function deleteAny(User $user): bool
    {
        return $this->canManageUsers($user);
    }

    public function restore(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target);
    }

    public function forceDelete(User $user, User $target): bool
    {
        return $this->delete($user, $target);
    }

    public function assignRole(User $user, User $target, UserRoleName $role): bool
    {
        if (! $this->canManageUsers($user) || $user->is($target)) {
            return false;
        }

        if ($this->isSuperAdministrator($user)) {
            return $role === UserRoleName::SuperAdmin
                || ! $this->isLastActiveSuperAdministrator($target);
        }

        return $role === UserRoleName::DepartmentRepresentative
            && (! $target->exists || $target->hasRole(UserRoleName::DepartmentRepresentative->value));
    }

    public function deactivate(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target)
            && $user->isNot($target)
            && ! $this->isLastActiveSuperAdministrator($target);
    }

    public function activate(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target) && $user->isNot($target);
    }

    public function enableLocalLogin(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target) && $user->isNot($target);
    }

    public function disableLocalLogin(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target) && $user->isNot($target);
    }

    public function sendInvitation(User $user, User $target): bool
    {
        return $this->canManageTarget($user, $target)
            && $user->isNot($target)
            && $target->is_active
            && $target->local_login_enabled
            && $target->invitation_accepted_at === null;
    }

    public function resetOidcBinding(User $user, User $target): bool
    {
        return $this->isSuperAdministrator($user)
            && $user->can(PermissionName::ManageOidcBindings->value)
            && $user->isNot($target)
            && $this->canManageTarget($user, $target);
    }

    private function canManageUsers(User $user): bool
    {
        return $user->can(PermissionName::ManageUsers->value);
    }

    private function canManageTarget(User $user, User $target): bool
    {
        if (! $this->canManageUsers($user)) {
            return false;
        }

        return $this->isSuperAdministrator($user)
            || $target->hasRole(UserRoleName::DepartmentRepresentative->value);
    }

    private function isSuperAdministrator(User $user): bool
    {
        return $user->hasRole(UserRoleName::SuperAdmin->value);
    }

    private function isLastActiveSuperAdministrator(User $target): bool
    {
        if (! $target->is_active || ! $this->isSuperAdministrator($target)) {
            return false;
        }

        return User::role(UserRoleName::SuperAdmin->value)
            ->where('is_active', true)
            ->count() <= 1;
    }
}
