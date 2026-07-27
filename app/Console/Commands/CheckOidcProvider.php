<?php

namespace App\Console\Commands;

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcAvailability;
use App\Support\Oidc\OidcFlowState;
use Illuminate\Console\Command;
use Throwable;

class CheckOidcProvider extends Command
{
    protected $signature = 'app:check-oidc-provider';

    protected $description = 'Validate configured OIDC provider discovery and authorization capabilities';

    public function handle(OidcAvailability $availability, OidcClient $client): int
    {
        if (! $availability->isAvailable()) {
            $this->components->error('OIDC is disabled, unavailable in the current mode, or incompletely configured.');

            return self::FAILURE;
        }

        try {
            $flow = new OidcFlowState(
                $this->randomValue(32),
                $this->randomValue(32),
                $this->randomValue(64),
            );
            $authorizationUrl = $client->authorizationUrl($flow);
            $authorizationHost = parse_url($authorizationUrl, PHP_URL_HOST);

            if (! is_string($authorizationHost) || $authorizationHost === '') {
                throw new \RuntimeException('OIDC authorization endpoint is invalid.');
            }
        } catch (Throwable $exception) {
            $this->components->error('OIDC provider preflight failed: '.$exception::class);

            return self::FAILURE;
        }

        $provider = trim((string) config('authentication.oidc.provider')) ?: 'configured';
        $this->components->info("OIDC provider preflight passed for {$provider}.");

        return self::SUCCESS;
    }

    private function randomValue(int $bytes): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }
}
