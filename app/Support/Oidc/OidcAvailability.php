<?php

namespace App\Support\Oidc;

use App\Enums\AuthenticationMode;

class OidcAvailability
{
    public function isAvailable(): bool
    {
        $mode = AuthenticationMode::tryFrom((string) config('authentication.mode'));

        return (bool) config('authentication.oidc.enabled')
            && in_array($mode, [AuthenticationMode::Hybrid, AuthenticationMode::Oidc], true)
            && $this->hasRequiredConfiguration();
    }

    private function hasRequiredConfiguration(): bool
    {
        foreach (['issuer', 'client_id', 'client_secret', 'redirect_uri', 'post_logout_redirect_uri'] as $key) {
            if (trim((string) config("authentication.oidc.{$key}")) === '') {
                return false;
            }
        }

        return config('authentication.oidc.client_auth_method') === 'client_secret_basic';
    }
}
