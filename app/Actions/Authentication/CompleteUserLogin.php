<?php

namespace App\Actions\Authentication;

use App\Enums\AuthenticationMethod;
use App\Enums\UserRoleName;
use App\Exceptions\OidcAccessDenied;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompleteUserLogin
{
    public function complete(Request $request, User $user, AuthenticationMethod $method): string
    {
        $destination = match (true) {
            $user->hasAnyRole([UserRoleName::SuperAdmin->value, UserRoleName::ProgrammeAdmin->value]) => '/'.config('admin.path', 'admin'),
            $user->hasRole(UserRoleName::DepartmentRepresentative->value) => '/orientation',
            default => null,
        };

        if ($destination === null) {
            throw new OidcAccessDenied;
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('authentication_method', $method->value);
        $loggedInAt = now();
        $timestamps = ['last_login_at' => $loggedInAt];
        $timestamps[$method === AuthenticationMethod::Oidc ? 'last_oidc_login_at' : 'last_local_login_at'] = $loggedInAt;
        $user->forceFill($timestamps)->saveQuietly();

        activity('authentication')
            ->causedBy($user)
            ->event($method->value.'_login')
            ->withProperty('method', $method->value)
            ->log('User logged in with '.$method->value);

        return $destination;
    }
}
