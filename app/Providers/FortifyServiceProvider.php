<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use App\Support\LocalAuthentication;
use App\Support\TrustedUrl;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(LocalAuthentication $localAuthentication): void
    {
        ResetPasswordNotification::createUrlUsing(
            fn (User $user, string $token): string => app(TrustedUrl::class)->route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]),
        );

        Fortify::loginView(function () use ($localAuthentication) {
            abort_unless($localAuthentication->isAvailable(), 404);

            return view('auth.login');
        });

        Fortify::requestPasswordResetLinkView(function () use ($localAuthentication) {
            abort_unless($localAuthentication->isAvailable(), 404);

            return view('auth.forgot-password');
        });

        Fortify::resetPasswordView(function (Request $request) use ($localAuthentication) {
            abort_unless($localAuthentication->isAvailable(), 404);

            return view('auth.reset-password', ['request' => $request]);
        });

        Fortify::authenticateUsing(function (Request $request) use ($localAuthentication): ?User {
            if (! $localAuthentication->isAvailable()) {
                return null;
            }

            $login = Str::lower(trim((string) $request->input('login')));

            $user = User::query()
                ->where(function ($query) use ($login): void {
                    $query->whereRaw('LOWER(email) = ?', [$login])
                        ->orWhereRaw('LOWER(username) = ?', [$login]);
                })
                ->first();

            if (! $user || ! $localAuthentication->userIsEligible($user)) {
                return null;
            }

            return Hash::check((string) $request->input('password'), $user->password)
                ? $user
                : null;
        });

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $login = Str::lower((string) $request->input(Fortify::username()));
            $throttleKey = Str::transliterate($login.'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });

        RateLimiter::for('password-email', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('password-update', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

    }
}
