<?php

use App\Contracts\OidcClient;
use App\Enums\UserRoleName;
use App\Models\User;
use App\Support\Oidc\OidcFlowState;
use App\Support\Oidc\OidcIdentity;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    config([
        'authentication.mode' => 'hybrid',
        'authentication.oidc.enabled' => true,
        'authentication.oidc.issuer' => 'https://issuer.example.test',
        'authentication.oidc.client_id' => 'orientation-app',
        'authentication.oidc.client_secret' => 'test-secret',
        'authentication.oidc.client_auth_method' => 'client_secret_basic',
        'authentication.oidc.redirect_uri' => 'http://localhost/auth/oidc/callback',
        'authentication.oidc.post_logout_redirect_uri' => 'http://localhost/auth/oidc/logout/complete',
    ]);
});

function fakeOidcClient(?OidcIdentity $identity = null): object
{
    return new class($identity) implements OidcClient
    {
        public int $resolved = 0;

        public function __construct(private readonly ?OidcIdentity $identity) {}

        public function authorizationUrl(OidcFlowState $flow): string
        {
            return 'https://issuer.example.test/authorize?state='.$flow->state;
        }

        public function resolveIdentity(string $code, OidcFlowState $flow): OidcIdentity
        {
            $this->resolved++;

            return $this->identity ?? throw new RuntimeException('No test identity.');
        }

        public function logoutUrl(string $state): ?string
        {
            return 'https://issuer.example.test/logout?state='.$state;
        }
    };
}

function oidcFlow(): array
{
    return [
        'state' => str_repeat('s', 43),
        'nonce' => str_repeat('n', 43),
        'code_verifier' => str_repeat('v', 64),
    ];
}

test('OIDC redirect creates state nonce and PKCE data', function () {
    $client = fakeOidcClient();
    app()->instance(OidcClient::class, $client);

    $response = $this->get('/auth/oidc/redirect');

    $response->assertRedirectContains('https://issuer.example.test/authorize?state=');
    $flow = session('oidc.flow');
    expect($flow)->toBeArray()
        ->and($flow['state'])->toBeString()->not->toBeEmpty()
        ->and($flow['nonce'])->toBeString()->not->toBeEmpty()
        ->and(strlen($flow['code_verifier']))->toBeGreaterThanOrEqual(43);
});

test('first OIDC login binds a provisioned active user and completes login', function () {
    $user = User::factory()->create(['email' => 'person@example.test']);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    $identity = new OidcIdentity('https://issuer.example.test', 'subject-1', 'PERSON@example.test', true, 'Person', 'person', []);
    app()->instance(OidcClient::class, fakeOidcClient($identity));

    $response = $this->withSession(['oidc.flow' => oidcFlow()])->get('/auth/oidc/callback?state='.str_repeat('s', 43).'&code=valid');

    $response->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);
    $user->refresh();
    expect($user->oidc_issuer)->toBe($identity->issuer)
        ->and($user->oidc_subject)->toBe($identity->subject)
        ->and($user->last_oidc_login_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'oidc_binding_created')->count())->toBe(1)
        ->and(Activity::query()->where('event', 'oidc_login')->count())->toBe(1);
});

test('an existing binding resolves by issuer and subject rather than changed email', function () {
    $user = User::factory()->create([
        'oidc_issuer' => 'https://issuer.example.test',
        'oidc_subject' => 'stable-subject',
    ]);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);
    $identity = new OidcIdentity('https://issuer.example.test', 'stable-subject', 'other@example.test', false, null, null, []);
    app()->instance(OidcClient::class, fakeOidcClient($identity));

    $this->withSession(['oidc.flow' => oidcFlow()])
        ->get('/auth/oidc/callback?state='.str_repeat('s', 43).'&code=valid')
        ->assertRedirect('/orientation');

    $this->assertAuthenticatedAs($user);
    expect(Activity::query()->where('event', 'oidc_binding_created')->exists())->toBeFalse();
});

test('OIDC callback fails closed before exchange for missing invalid or cancelled state', function (string $query) {
    $client = fakeOidcClient();
    app()->instance(OidcClient::class, $client);

    $this->withSession(['oidc.flow' => oidcFlow()])
        ->get('/auth/oidc/callback?'.$query)
        ->assertRedirect(route('oidc.error'));

    expect($client->resolved)->toBe(0)
        ->and(session('oidc.flow'))->toBeNull();
    $this->assertGuest();
})->with([
    'missing state' => 'code=valid',
    'invalid state' => 'state=wrong&code=valid',
    'provider cancellation' => 'state='.str_repeat('s', 43).'&error=access_denied',
]);

test('OIDC callback fails closed when nonce or PKCE session state is missing', function (array $flow) {
    $client = fakeOidcClient();
    app()->instance(OidcClient::class, $client);

    $this->withSession(['oidc.flow' => $flow])
        ->get('/auth/oidc/callback?state='.str_repeat('s', 43).'&code=valid')
        ->assertRedirect(route('oidc.error'));

    expect($client->resolved)->toBe(0);
    $this->assertGuest();
})->with([
    'missing nonce' => [['state' => str_repeat('s', 43), 'code_verifier' => str_repeat('v', 64)]],
    'missing PKCE verifier' => [['state' => str_repeat('s', 43), 'nonce' => str_repeat('n', 43)]],
]);

test('OIDC first binding denies unsafe local account states', function (string $condition) {
    $user = User::factory()->create(['email' => 'person@example.test']);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);

    if ($condition === 'unauthorized role') {
        $user->syncRoles([]);
    }

    match ($condition) {
        'inactive' => $user->update(['is_active' => false]),
        'already bound' => $user->update(['oidc_issuer' => 'https://other.test', 'oidc_subject' => 'other']),
        default => null,
    };

    $identity = new OidcIdentity(
        'https://issuer.example.test',
        'new-subject',
        $condition === 'unprovisioned' ? 'missing@example.test' : 'person@example.test',
        $condition !== 'unverified',
        null,
        null,
        [],
    );
    app()->instance(OidcClient::class, fakeOidcClient($identity));

    $this->withSession(['oidc.flow' => oidcFlow()])
        ->get('/auth/oidc/callback?state='.str_repeat('s', 43).'&code=valid')
        ->assertRedirect(route('oidc.error'));

    $this->assertGuest();
    expect(Activity::query()->where('event', 'oidc_binding_created')->exists())->toBeFalse();
    if ($condition === 'unauthorized role') {
        expect($user->refresh()->oidc_issuer)->toBeNull()
            ->and($user->oidc_subject)->toBeNull();
    }
})->with(['inactive', 'already bound', 'unprovisioned', 'unverified', 'unauthorized role']);

test('OIDC logout always destroys the Laravel session and uses provider logout', function () {
    $user = User::factory()->create();
    app()->instance(OidcClient::class, fakeOidcClient());

    $response = $this->actingAs($user)->post('/auth/oidc/logout');

    $response->assertRedirectContains('https://issuer.example.test/logout?state=');
    $this->assertGuest();
});

test('standard application logout is provider aware when OIDC is enabled', function () {
    $user = User::factory()->create();
    app()->instance(OidcClient::class, fakeOidcClient());

    $this->actingAs($user)->post('/logout')
        ->assertRedirectContains('https://issuer.example.test/logout?state=');

    $this->assertGuest();
});

test('Filament logout is provider aware when OIDC is enabled', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    app()->instance(OidcClient::class, fakeOidcClient());

    $this->actingAs($user)->post('/admin/logout')
        ->assertRedirectContains('https://issuer.example.test/logout?state=');

    $this->assertGuest();
});

test('replaying a successful OIDC callback does not repeat binding or login events', function () {
    $user = User::factory()->create(['email' => 'person@example.test']);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    $identity = new OidcIdentity('https://issuer.example.test', 'subject-1', 'person@example.test', true, null, null, []);
    app()->instance(OidcClient::class, fakeOidcClient($identity));
    $callback = '/auth/oidc/callback?state='.str_repeat('s', 43).'&code=valid';

    $this->withSession(['oidc.flow' => oidcFlow()])->get($callback)->assertRedirect('/admin');
    $this->get($callback)->assertRedirect('/');

    expect(Activity::query()->where('event', 'oidc_binding_created')->count())->toBe(1)
        ->and(Activity::query()->where('event', 'oidc_login')->count())->toBe(1);
});

test('OIDC routes are unavailable in local mode or with incomplete configuration', function (array $configuration) {
    config($configuration);
    app()->instance(OidcClient::class, fakeOidcClient());

    $this->get('/auth/oidc/redirect')->assertNotFound();
})->with([
    'local mode' => [['authentication.mode' => 'local']],
    'disabled' => [['authentication.oidc.enabled' => false]],
    'missing issuer' => [['authentication.oidc.issuer' => null]],
    'unsupported client authentication' => [['authentication.oidc.client_auth_method' => 'private_key_jwt']],
    'unsupported signing algorithm' => [['authentication.oidc.id_token_signing_alg' => 'none']],
]);

test('OIDC availability supports confidential and public provider registrations', function (array $configuration) {
    config($configuration);
    app()->instance(OidcClient::class, fakeOidcClient());

    $this->get('/auth/oidc/redirect')->assertRedirectContains('https://issuer.example.test/authorize');
})->with([
    'client secret POST' => [[
        'authentication.oidc.client_auth_method' => 'client_secret_post',
    ]],
    'client secret JWT' => [[
        'authentication.oidc.client_auth_method' => 'client_secret_jwt',
    ]],
    'public PKCE client without secret or provider logout' => [[
        'authentication.oidc.client_auth_method' => 'none',
        'authentication.oidc.client_secret' => null,
        'authentication.oidc.post_logout_redirect_uri' => null,
    ]],
]);

test('OIDC redirect is available in OIDC-only mode', function () {
    config()->set('authentication.mode', 'oidc');
    app()->instance(OidcClient::class, fakeOidcClient());

    $this->get('/auth/oidc/redirect')->assertRedirectContains('https://issuer.example.test/authorize');
});

test('the Arabic OIDC error is localized and direction aware', function () {
    $response = $this->withSession(['locale' => 'ar'])->get('/auth/oidc/error');

    $response->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('تعذر إكمال تسجيل الدخول');
});
