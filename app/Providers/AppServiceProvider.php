<?php

namespace App\Providers;

use App\Contracts\OidcClient;
use App\Http\Responses\OidcAwareLogoutResponse;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Observers\AdministrativeModelObserver;
use App\Services\Oidc\FacileOidcClient;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LogoutResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(OidcClient::class, FacileOidcClient::class);
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LogoutResponse::class, OidcAwareLogoutResponse::class);
        $this->app->bind(LogoutResponse::class, OidcAwareLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Department::observe(AdministrativeModelObserver::class);
        SessionDuration::observe(AdministrativeModelObserver::class);
        DeliveryMethod::observe(AdministrativeModelObserver::class);
        OrientationProgramme::observe(AdministrativeModelObserver::class);
        Presenter::observe(AdministrativeModelObserver::class);
        OperationalRecipient::observe(AdministrativeModelObserver::class);
    }
}
