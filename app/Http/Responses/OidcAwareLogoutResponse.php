<?php

namespace App\Http\Responses;

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcAvailability;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LogoutResponse as FortifyLogoutResponse;
use Throwable;

class OidcAwareLogoutResponse implements FilamentLogoutResponse, FortifyLogoutResponse
{
    public function __construct(
        private readonly OidcClient $client,
        private readonly OidcAvailability $availability,
    ) {}

    public function toResponse($request): RedirectResponse
    {
        if ($this->availability->isAvailable()) {
            try {
                $logoutUrl = $this->client->logoutUrl(bin2hex(random_bytes(24)));

                if ($logoutUrl !== null) {
                    return redirect()->away($logoutUrl);
                }
            } catch (Throwable) {
                // The application session has already been destroyed by the logout controller.
            }
        }

        return redirect('/');
    }
}
