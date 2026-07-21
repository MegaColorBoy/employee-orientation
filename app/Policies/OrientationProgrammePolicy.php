<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\ProgrammeStatus;
use App\Models\OrientationProgramme;
use App\Models\User;

class OrientationProgrammePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user)
            && ! $this->hasStatus($orientationProgramme, ProgrammeStatus::Archived);
    }

    public function delete(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user)
            && $this->hasStatus($orientationProgramme, ProgrammeStatus::Draft);
    }

    public function restore(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user) && ! $orientationProgramme->orientationSessions()->exists();
    }

    public function open(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    public function close(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    public function revertToDraft(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    public function archive(User $user, OrientationProgramme $orientationProgramme): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can(PermissionName::ManageProgrammes->value);
    }

    private function hasStatus(OrientationProgramme $programme, ProgrammeStatus $status): bool
    {
        return $programme->getAttribute('status') === $status;
    }
}
