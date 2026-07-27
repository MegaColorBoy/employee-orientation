<?php

use App\Support\Oidc\OidcClaimGuard;
use App\Support\Oidc\OidcFlowState;

function secureOidcFlow(): OidcFlowState
{
    return new OidcFlowState(str_repeat('s', 43), str_repeat('n', 43), str_repeat('v', 64));
}

function validOidcClaims(): array
{
    return [
        'iss' => 'https://issuer.example.test',
        'sub' => 'subject',
        'aud' => 'orientation-app',
        'nonce' => str_repeat('n', 43),
        'email' => 'person@example.test',
        'email_verified' => true,
    ];
}

test('OIDC claim guard accepts matching validated claims', function () {
    config([
        'authentication.oidc.issuer' => 'https://issuer.example.test',
        'authentication.oidc.client_id' => 'orientation-app',
    ]);

    $identity = app(OidcClaimGuard::class)->normalize(validOidcClaims(), ['sub' => 'subject'], secureOidcFlow());

    expect($identity->subject)->toBe('subject')
        ->and($identity->emailVerified)->toBeTrue();
});

test('OIDC claim guard fails closed for missing or invalid nonce', function (mixed $nonce) {
    $claims = validOidcClaims();

    if ($nonce === null) {
        unset($claims['nonce']);
    } else {
        $claims['nonce'] = $nonce;
    }

    app(OidcClaimGuard::class)->normalize($claims, ['sub' => 'subject'], secureOidcFlow());
})->throws(UnexpectedValueException::class)->with([null, 'wrong']);

test('OIDC claim guard requires correct azp for multiple audiences', function (mixed $azp) {
    config()->set('authentication.oidc.client_id', 'orientation-app');
    $claims = validOidcClaims();
    $claims['aud'] = ['orientation-app', 'another-client'];

    if ($azp !== null) {
        $claims['azp'] = $azp;
    }

    app(OidcClaimGuard::class)->normalize($claims, ['sub' => 'subject'], secureOidcFlow());
})->throws(UnexpectedValueException::class)->with([null, 'another-client']);

test('OIDC claim guard accepts the client as azp for multiple audiences', function () {
    config([
        'authentication.oidc.issuer' => 'https://issuer.example.test',
        'authentication.oidc.client_id' => 'orientation-app',
    ]);
    $claims = validOidcClaims();
    $claims['aud'] = ['orientation-app', 'another-client'];
    $claims['azp'] = 'orientation-app';

    expect(app(OidcClaimGuard::class)->normalize($claims, ['sub' => 'subject'], secureOidcFlow())->subject)->toBe('subject');
});

test('OIDC claim guard rejects a UserInfo subject mismatch', function (array $userInfo) {
    app(OidcClaimGuard::class)->normalize(validOidcClaims(), $userInfo, secureOidcFlow());
})->throws(UnexpectedValueException::class)->with([
    'missing subject' => [[]],
    'different subject' => [['sub' => 'different']],
]);

test('OIDC claim guard can use validated ID-token claims without UserInfo', function () {
    $identity = app(OidcClaimGuard::class)->normalize(validOidcClaims(), null, secureOidcFlow());

    expect($identity->issuer)->toBe('https://issuer.example.test')
        ->and($identity->subject)->toBe('subject')
        ->and($identity->email)->toBe('person@example.test');
});

test('OIDC claim guard requires the validated issuer claim', function () {
    $claims = validOidcClaims();
    unset($claims['iss']);

    app(OidcClaimGuard::class)->normalize($claims, null, secureOidcFlow());
})->throws(UnexpectedValueException::class);

test('OIDC flow state rejects missing nonce or PKCE verifier', function (array $values) {
    OidcFlowState::fromArray($values);
})->throws(InvalidArgumentException::class)->with([
    'missing nonce' => [['state' => 'state', 'code_verifier' => str_repeat('v', 64)]],
    'missing verifier' => [['state' => 'state', 'nonce' => 'nonce']],
    'short verifier' => [['state' => 'state', 'nonce' => 'nonce', 'code_verifier' => 'short']],
]);
