<?php

namespace App\Support;

use App\Enums\AuthenticationMode;
use App\Enums\UserRoleName;
use App\Models\User;

class LocalAuthentication
{
    public function isAvailable(): bool
    {
        $mode = AuthenticationMode::tryFrom((string) config('authentication.mode'));

        return (bool) config('authentication.local_login_route_enabled')
            && $mode instanceof AuthenticationMode;
    }

    public function userIsEligible(User $user): bool
    {
        $mode = AuthenticationMode::tryFrom((string) config('authentication.mode'));

        return $this->isAvailable()
            && $user->is_active
            && $user->local_login_enabled
            && ! $user->trashed()
            && ($mode !== AuthenticationMode::Oidc || $user->hasRole(UserRoleName::SuperAdmin->value));
    }
}
