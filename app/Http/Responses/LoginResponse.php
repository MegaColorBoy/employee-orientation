<?php

namespace App\Http\Responses;

use App\Enums\AuthenticationMethod;
use App\Enums\UserRoleName;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        /** @var Request $request */
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $loggedInAt = now();

        $user->forceFill([
            'last_login_at' => $loggedInAt,
            'last_local_login_at' => $loggedInAt,
        ])->saveQuietly();

        activity('authentication')
            ->causedBy($user)
            ->event('local_login')
            ->withProperty('method', AuthenticationMethod::Local->value)
            ->log('User logged in locally');

        $destination = match (true) {
            $user->hasAnyRole([
                UserRoleName::SuperAdmin->value,
                UserRoleName::ProgrammeAdmin->value,
            ]) => '/'.config('admin.path', 'admin'),
            $user->hasRole(UserRoleName::DepartmentRepresentative->value) => '/orientation',
            default => null,
        };

        if ($destination === null) {
            auth()->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = __('auth.errors.unauthorized_account');

            return $request->wantsJson()
                ? new JsonResponse(['message' => $message], 403)
                : redirect()->route('login')->withErrors(['login' => $message]);
        }

        if ($request->wantsJson()) {
            return new JsonResponse(['redirect' => $destination]);
        }

        return new RedirectResponse($destination);
    }
}
