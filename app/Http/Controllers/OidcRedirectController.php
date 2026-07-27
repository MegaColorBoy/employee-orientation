<?php

namespace App\Http\Controllers;

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcAvailability;
use App\Support\Oidc\OidcFlowState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OidcRedirectController extends Controller
{
    public function __invoke(Request $request, OidcClient $client, OidcAvailability $availability): RedirectResponse
    {
        abort_unless($availability->isAvailable(), 404);

        $flow = new OidcFlowState(
            $this->randomValue(32),
            $this->randomValue(32),
            $this->randomValue(64),
        );
        $request->session()->put('oidc.flow', $flow->toArray());

        return redirect()->away($client->authorizationUrl($flow));
    }

    private function randomValue(int $bytes): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }
}
