<?php

namespace App\Support\Oidc;

use UnexpectedValueException;

class OidcClaimGuard
{
    /**
     * @param  array<string, mixed>  $idTokenClaims
     * @param  array<string, mixed>|null  $userInfoClaims
     */
    public function normalize(array $idTokenClaims, ?array $userInfoClaims, OidcFlowState $flow): OidcIdentity
    {
        if (($idTokenClaims['nonce'] ?? null) !== $flow->nonce) {
            throw new UnexpectedValueException('OIDC nonce validation failed.');
        }

        $audience = $idTokenClaims['aud'] ?? null;
        if (is_array($audience) && count($audience) > 1
            && ($idTokenClaims['azp'] ?? null) !== config('authentication.oidc.client_id')) {
            throw new UnexpectedValueException('OIDC authorized-party validation failed.');
        }

        if ($userInfoClaims !== null) {
            $idTokenSubject = $idTokenClaims['sub'] ?? null;
            $userInfoSubject = $userInfoClaims['sub'] ?? null;
            if (! is_string($idTokenSubject) || ! is_string($userInfoSubject)
                || ! hash_equals($idTokenSubject, $userInfoSubject)) {
                throw new UnexpectedValueException('OIDC UserInfo subject validation failed.');
            }
        }

        $normalizedClaims = array_intersect_key(
            array_merge($idTokenClaims, $userInfoClaims ?? []),
            array_fill_keys(array_values((array) config('authentication.oidc.claims')), true),
        );

        $issuer = $idTokenClaims['iss'] ?? null;
        if (! is_string($issuer) || $issuer === '') {
            throw new UnexpectedValueException('OIDC identity is missing a validated issuer.');
        }

        return OidcIdentity::fromClaims($issuer, $normalizedClaims);
    }
}
