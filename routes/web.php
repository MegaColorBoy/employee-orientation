<?php

use App\Enums\UserRoleName;
use App\Http\Controllers\AdminOrientationSessionPrintController;
use App\Http\Controllers\InvitationPasswordController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OidcCallbackController;
use App\Http\Controllers\OidcLogoutController;
use App\Http\Controllers\OidcRedirectController;
use App\Http\Controllers\OrientationController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user instanceof User) {
        $destination = match (true) {
            $user->hasAnyRole([UserRoleName::SuperAdmin->value, UserRoleName::ProgrammeAdmin->value]) => '/'.config('admin.path', 'admin'),
            $user->hasRole(UserRoleName::DepartmentRepresentative->value) => '/orientation',
            default => null,
        };

        if ($destination !== null) {
            return redirect($destination);
        }
    }

    return view('welcome');
})->middleware(EnsureUserIsActive::class);

Route::get('/orientation', [OrientationController::class, 'index'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation');

Route::post('/orientation/draft', [OrientationController::class, 'saveDraft'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation.draft');

Route::post('/orientation/submit', [OrientationController::class, 'submit'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation.submit');

Route::get('/orientation/print', [OrientationController::class, 'printView'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation.print');

Route::prefix((string) config('admin.path', 'admin'))
    ->middleware(['auth', EnsureUserIsActive::class, 'can:access_admin_panel'])
    ->group(function () {
        Route::get('/orientation-session-reports/{orientationSession}/print', [AdminOrientationSessionPrintController::class, 'individual'])
            ->name('admin.orientation-sessions.print');
        Route::get('/orientation-programme-reports/{orientationProgramme}/print', [AdminOrientationSessionPrintController::class, 'consolidated'])
            ->name('admin.orientation-sessions.print-programme');
    });

Route::post('/locale/{locale}', LocaleController::class)
    ->name('locale.update');

Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/auth/oidc/redirect', OidcRedirectController::class)->name('oidc.redirect');
    Route::get('/auth/oidc/callback', OidcCallbackController::class)->name('oidc.callback');
});

Route::view('/auth/oidc/error', 'auth.oidc-error')->name('oidc.error');
Route::post('/auth/oidc/logout', OidcLogoutController::class)
    ->middleware(['auth', 'throttle:10,1'])
    ->name('oidc.logout');
Route::get('/auth/oidc/logout/complete', fn () => redirect('/'))
    ->name('oidc.logout.complete');

Route::middleware(['guest', 'throttle:6,1'])->group(function () {
    Route::get('/invitation/{token}', [InvitationPasswordController::class, 'create'])
        ->name('invitation.password.create');
    Route::post('/invitation/{token}/password', [InvitationPasswordController::class, 'store'])
        ->name('invitation.password.store');
});
