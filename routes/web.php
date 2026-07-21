<?php

use App\Http\Controllers\InvitationPasswordController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrientationController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/orientation', [OrientationController::class, 'index'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation');

Route::post('/orientation/draft', [OrientationController::class, 'saveDraft'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation.draft');

Route::post('/orientation/submit', [OrientationController::class, 'submit'])
    ->middleware(['auth', EnsureUserIsActive::class, 'can:submit_department_orientation_session'])
    ->name('orientation.submit');

Route::post('/locale/{locale}', LocaleController::class)
    ->name('locale.update');

Route::middleware(['guest', 'throttle:6,1'])->group(function () {
    Route::get('/invitation/{token}', [InvitationPasswordController::class, 'create'])
        ->name('invitation.password.create');
    Route::post('/invitation/{token}/password', [InvitationPasswordController::class, 'store'])
        ->name('invitation.password.store');
});
