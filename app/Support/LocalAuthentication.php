<?php

namespace App\Support;

use App\Enums\AuthenticationMode;
use App\Models\User;

class LocalAuthentication
{
    public function isAvailable(): bool
    {
        $mode = AuthenticationMode::tryFrom((string) config('authentication.mode'));

        return (bool) config('authentication.local_login_route_enabled')
            && in_array($mode, [AuthenticationMode::Local, AuthenticationMode::Hybrid], true);
    }

    public function userIsEligible(User $user): bool
    {
        return $this->isAvailable()
            && $user->is_active
            && $user->local_login_enabled
            && ! $user->trashed();
    }
}
