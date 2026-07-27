<?php

namespace App\Services\Oidc;

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcClaimGuard;
use App\Support\Oidc\OidcFlowState;
use App\Support\Oidc\OidcIdentity;
use App\Support\Oidc\OidcProviderConfiguration;
use App\Support\PsrSimpleCache;
use Facile\JoseVerifier\JWK\JwksProviderBuilder;
use Facile\OpenIDClient\Client\ClientBuilder;
use Facile\OpenIDClient\Client\ClientInterface;
use Facile\OpenIDClient\Client\Metadata\ClientMetadata;
use Facile\OpenIDClient\Issuer\IssuerBuilder;
use Facile\OpenIDClient\Issuer\Metadata\Provider\MetadataProviderBuilder;
use Facile\OpenIDClient\Service\Builder\AuthorizationServiceBuilder;
use Facile\OpenIDClient\Service\Builder\UserInfoServiceBuilder;
use Facile\OpenIDClient\Session\AuthSession;
use Psr\Http\Client\ClientInterface as HttpClient;
use Symfony\Component\HttpClient\HttpClient as SymfonyHttpClient;
use Symfony\Component\HttpClient\Psr18Client;

class FacileOidcClient implements OidcClient
{
    public function __construct(
        private readonly OidcClaimGuard $claimGuard,
        private readonly OidcProviderConfiguration $configuration,
    ) {}

    public function authorizationUrl(OidcFlowState $flow): string
    {
        return (new AuthorizationServiceBuilder)->build()->getAuthorizationUri($this->client(), [
            'scope' => (string) config('authentication.oidc.scopes'),
            'state' => $flow->state,
            'nonce' => $flow->nonce,
            'code_challenge' => $this->base64Url(hash('sha256', $flow->codeVerifier, true)),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function resolveIdentity(string $code, OidcFlowState $flow): OidcIdentity
    {
        $authSession = AuthSession::fromArray($flow->toArray());
        $client = $this->client();
        $tokenSet = (new AuthorizationServiceBuilder)->build()->callback(
            $client,
            // @phpstan-ignore-next-line The package's PHPDoc omits valid callback parameters.
            ['code' => $code, 'state' => $flow->state],
            (string) config('authentication.oidc.redirect_uri'),
            $authSession,
        );
        /** @var array<string, mixed> $claims */
        $claims = $tokenSet->claims();

        $userInfo = $this->configuration->usesUserInfo()
            ? (new UserInfoServiceBuilder)->build()->getUserInfo(
                $client,
                $tokenSet,
                $this->configuration->userInfoUsesBody(),
            )
            : null;

        return $this->claimGuard->normalize($claims, $userInfo, $flow);
    }

    public function logoutUrl(string $state): ?string
    {
        $metadata = $this->client()->getIssuer()->getMetadata()->toArray();
        $endpoint = $metadata['end_session_endpoint'] ?? null;
        $postLogoutRedirectUri = $this->configuration->postLogoutRedirectUri();

        if (! is_string($endpoint) || $endpoint === '' || $postLogoutRedirectUri === null) {
            return null;
        }

        return $endpoint.'?'.http_build_query([
            'client_id' => config('authentication.oidc.client_id'),
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
            'state' => $state,
        ]);
    }

    private function client(): ClientInterface
    {
        $cache = new PsrSimpleCache(cache()->store());
        $httpClient = $this->httpClient();
        $metadataProvider = (new MetadataProviderBuilder)
            ->setHttpClient($httpClient)
            ->setCache($cache)
            ->setCacheTtl((int) config('authentication.oidc.metadata_cache_ttl'));
        $jwksProvider = (new JwksProviderBuilder)
            ->withHttpClient($httpClient)
            ->withCache($cache)
            ->withCacheTtl((int) config('authentication.oidc.jwks_cache_ttl'));
        $issuer = (new IssuerBuilder)
            ->setMetadataProviderBuilder($metadataProvider)
            ->setJwksProviderBuilder($jwksProvider)
            ->build($this->configuration->discoveryUrl());
        $issuerMetadata = $issuer->getMetadata()->toArray();
        $this->configuration->assertSupports($issuerMetadata);
        $clientMetadata = [
            'client_id' => (string) config('authentication.oidc.client_id'),
            'token_endpoint_auth_method' => $this->configuration->clientAuthMethod(),
            'redirect_uris' => [(string) config('authentication.oidc.redirect_uri')],
            'response_types' => ['code'],
            'id_token_signed_response_alg' => $this->configuration->signingAlgorithm(),
        ];

        if ($this->configuration->clientAuthMethod() !== 'none') {
            $clientMetadata['client_secret'] = (string) config('authentication.oidc.client_secret');
        }

        $metadata = ClientMetadata::fromArray($clientMetadata);

        return (new ClientBuilder)
            ->setIssuer($issuer)
            ->setClientMetadata($metadata)
            ->setHttpClient($httpClient)
            ->build();
    }

    private function httpClient(): HttpClient
    {
        $internalHost = trim((string) config('authentication.oidc.internal_host'));
        $issuerHost = parse_url((string) config('authentication.oidc.issuer'), PHP_URL_HOST);

        if ($internalHost === '' || ! is_string($issuerHost) || $issuerHost === '') {
            return new Psr18Client;
        }

        $internalAddress = gethostbyname($internalHost);
        if ($internalAddress === $internalHost) {
            throw new \RuntimeException('OIDC internal host cannot be resolved.');
        }

        return new Psr18Client(SymfonyHttpClient::create([
            'resolve' => [$issuerHost => $internalAddress],
        ]));
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
