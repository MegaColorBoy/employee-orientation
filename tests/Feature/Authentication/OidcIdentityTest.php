<?php

use App\Support\Oidc\OidcIdentity;

test('OIDC identity normalizes only configured typed claims', function () {
    $identity = OidcIdentity::fromClaims('https://issuer.test', [
        'sub' => ' subject ',
        'email' => ' person@example.test ',
        'email_verified' => true,
        'name' => 'Person',
        'preferred_username' => 'person',
        'groups' => ['one', 'one', 'two'],
        'untrusted_role' => 'super_admin',
    ]);

    expect($identity->subject)->toBe('subject')
        ->and($identity->email)->toBe('person@example.test')
        ->and($identity->emailVerified)->toBeTrue()
        ->and($identity->groups)->toBe(['one', 'two'])
        ->and(property_exists($identity, 'untrusted_role'))->toBeFalse();
});

test('OIDC identity rejects wrongly typed allowlisted claims', function (array $claims) {
    OidcIdentity::fromClaims('https://issuer.test', array_merge(['sub' => 'subject'], $claims));
})->throws(UnexpectedValueException::class)->with([
    [['email' => ['not-a-string']]],
    [['email_verified' => 'true']],
    [['groups' => 'administrators']],
    [['groups' => ['valid', 12]]],
]);
