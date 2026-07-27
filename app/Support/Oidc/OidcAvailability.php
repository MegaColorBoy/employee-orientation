<?php

namespace App\Support\Oidc;

use App\Enums\AuthenticationMode;

class OidcAvailability
{
    public function __construct(private readonly OidcProviderConfiguration $configuration) {}

    public function isAvailable(): bool
    {
        $mode = AuthenticationMode::tryFrom((string) config('authentication.mode'));

        return (bool) config('authentication.oidc.enabled')
            && in_array($mode, [AuthenticationMode::Hybrid, AuthenticationMode::Oidc], true)
            && $this->configuration->isLocallyValid();
    }
}
