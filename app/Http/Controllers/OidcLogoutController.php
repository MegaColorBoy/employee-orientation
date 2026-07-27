<?php

namespace App\Http\Controllers;

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class OidcLogoutController extends Controller
{
    public function __invoke(Request $request, OidcClient $client, OidcAvailability $availability): RedirectResponse
    {
        $logoutUrl = null;

        if ($availability->isAvailable()) {
            try {
                $logoutUrl = $client->logoutUrl(bin2hex(random_bytes(24)));
            } catch (Throwable) {
                $logoutUrl = null;
            }
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $logoutUrl === null ? redirect('/') : redirect()->away($logoutUrl);
    }
}
