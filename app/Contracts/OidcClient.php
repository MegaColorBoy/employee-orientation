<?php

namespace App\Contracts;

use App\Support\Oidc\OidcFlowState;
use App\Support\Oidc\OidcIdentity;

interface OidcClient
{
    public function authorizationUrl(OidcFlowState $flow): string;

    public function resolveIdentity(string $code, OidcFlowState $flow): OidcIdentity;

    public function logoutUrl(string $state): ?string;
}
