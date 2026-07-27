<?php

namespace App\Exceptions;

use RuntimeException;

class OidcAccessDenied extends RuntimeException
{
    public function __construct(public readonly string $translationKey = 'auth.errors.oidc_access_denied')
    {
        parent::__construct('OIDC application access denied.');
    }
}
