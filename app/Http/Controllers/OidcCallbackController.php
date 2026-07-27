<?php

namespace App\Http\Controllers;

use App\Actions\Authentication\CompleteUserLogin;
use App\Actions\Authentication\OidcUserResolver;
use App\Contracts\OidcClient;
use App\Enums\AuthenticationMethod;
use App\Exceptions\OidcAccessDenied;
use App\Support\Oidc\OidcAvailability;
use App\Support\Oidc\OidcFlowState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class OidcCallbackController extends Controller
{
    public function __invoke(
        Request $request,
        OidcClient $client,
        OidcAvailability $availability,
        OidcUserResolver $resolver,
        CompleteUserLogin $login,
    ): RedirectResponse {
        abort_unless($availability->isAvailable(), 404);

        try {
            $stored = $request->session()->pull('oidc.flow');
            $flow = OidcFlowState::fromArray(is_array($stored) ? $stored : []);
            $returnedState = $request->query('state');

            if (! is_string($returnedState) || ! hash_equals($flow->state, $returnedState)) {
                throw new OidcAccessDenied('auth.errors.oidc_invalid_response');
            }

            if ($request->query->has('error')) {
                throw new OidcAccessDenied('auth.errors.oidc_cancelled');
            }

            $code = $request->query('code');
            if (! is_string($code) || $code === '') {
                throw new OidcAccessDenied('auth.errors.oidc_invalid_response');
            }

            $user = $resolver->resolve($client->resolveIdentity($code, $flow));
            $destination = $login->complete($request, $user, AuthenticationMethod::Oidc);

            return redirect()->to($destination);
        } catch (OidcAccessDenied $exception) {
            return redirect()->route('oidc.error')->withErrors(['oidc' => __($exception->translationKey)]);
        } catch (Throwable $exception) {
            Log::warning('OIDC authentication failed.', ['exception_type' => $exception::class]);

            return redirect()->route('oidc.error')->withErrors(['oidc' => __('auth.errors.oidc_validation_failed')]);
        }
    }
}
