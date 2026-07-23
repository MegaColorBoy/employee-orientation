<?php

namespace App\Providers;

use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Observers\AdministrativeModelObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
