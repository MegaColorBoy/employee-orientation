<?php

namespace App\Http\Controllers;

use App\Enums\AuthenticationMethod;
use App\Models\User;
use App\Support\LocalAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvitationPasswordController extends Controller
{
    public function create(Request $request, string $token, LocalAuthentication $localAuthentication): View
    {
        abort_unless($localAuthentication->isAvailable(), 404);

        return view('auth.invitation-password', [
            'email' => (string) $request->query('email'),
            'token' => $token,
        ]);
    }

    public function store(Request $request, string $token, LocalAuthentication $localAuthentication): RedirectResponse
    {
        abort_unless($localAuthentication->isAvailable(), 404);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::default(), 'confirmed'],
        ]);

        $status = Password::broker(config('fortify.passwords'))->reset(
            [
                'email' => Str::lower($validated['email']),
                'password' => $validated['password'],
                'password_confirmation' => $request->string('password_confirmation')->toString(),
                'token' => $token,
            ],
            function (User $user, string $password) use ($localAuthentication): void {
                if (! $localAuthentication->userIsEligible($user) || ! $user->hasPendingInvitation()) {
                    throw ValidationException::withMessages([
                        'email' => 'This password setup link is invalid or has expired.',
                    ]);
                }

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'invitation_accepted_at' => now(),
                ])->save();

                activity('users')
                    ->causedBy($user)
                    ->performedOn($user)
                    ->event('user_invitation_accepted')
                    ->withProperty('method', AuthenticationMethod::Local->value)
                    ->log('User accepted invitation and set a local password');
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This password setup link is invalid or has expired.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Your password has been set. You can now sign in.');
    }
}
