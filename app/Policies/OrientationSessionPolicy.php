<?php

namespace App\Policies;

use App\Enums\OrientationSessionStatus;
use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\OrientationSession;
use App\Models\User;

class OrientationSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::ViewAllOrientationSessions->value);
    }

    public function view(User $user, OrientationSession $orientationSession): bool
    {
        return $user->can(PermissionName::ViewAllOrientationSessions->value)
            || $this->ownsDepartmentSession($user, $orientationSession);
    }

    public function create(User $user): bool
    {
        return $user->department_id !== null
            && $user->can(PermissionName::SubmitDepartmentOrientationSession->value);
    }

    public function update(User $user, OrientationSession $orientationSession): bool
    {
        return $user->can(PermissionName::ViewAllOrientationSessions->value)
            || ($this->ownsDepartmentSession($user, $orientationSession)
                && $this->hasStatus($orientationSession, OrientationSessionStatus::Draft));
    }

    public function delete(User $user, OrientationSession $orientationSession): bool
    {
        return $user->hasRole(UserRoleName::SuperAdmin->value);
    }

    public function restore(User $user, OrientationSession $orientationSession): bool
    {
        return $user->hasRole(UserRoleName::SuperAdmin->value);
    }

    public function forceDelete(User $user, OrientationSession $orientationSession): bool
    {
        return false;
    }

    public function submit(User $user, OrientationSession $orientationSession): bool
    {
        return $this->ownsDepartmentSession($user, $orientationSession)
            && $this->hasStatus($orientationSession, OrientationSessionStatus::Draft);
    }

    public function reopen(User $user, OrientationSession $orientationSession): bool
    {
        return $user->can(PermissionName::ReopenOrientationSessions->value)
            && $this->hasStatus($orientationSession, OrientationSessionStatus::Submitted);
    }

    public function export(User $user): bool
    {
        return $user->can(PermissionName::ExportOrientationSessions->value);
    }

    private function ownsDepartmentSession(User $user, OrientationSession $orientationSession): bool
    {
        return $user->department_id !== null
            && $user->department_id === $orientationSession->department_id
            && $user->can(PermissionName::SubmitDepartmentOrientationSession->value);
    }

    private function hasStatus(OrientationSession $orientationSession, OrientationSessionStatus $status): bool
    {
        $currentStatus = $orientationSession->getAttribute('status');

        return $currentStatus instanceof OrientationSessionStatus && $currentStatus === $status;
    }
}
