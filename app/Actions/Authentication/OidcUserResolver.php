<?php

namespace App\Actions\Authentication;

use App\Enums\UserRoleName;
use App\Exceptions\OidcAccessDenied;
use App\Models\User;
use App\Support\Oidc\OidcIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OidcUserResolver
{
    public function resolve(OidcIdentity $identity): User
    {
        $bound = User::query()
            ->where('oidc_issuer', $identity->issuer)
            ->where('oidc_subject', $identity->subject)
            ->first();

        if ($bound instanceof User) {
            $this->ensureActive($bound);

            return $bound;
        }

        if (! $identity->emailVerified || $identity->email === null) {
            throw new OidcAccessDenied('auth.errors.oidc_verified_email_required');
        }

        try {
            return DB::transaction(function () use ($identity): User {
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [Str::lower(trim($identity->email ?? ''))])
                    ->lockForUpdate()
                    ->first();

                if (! $user instanceof User) {
                    throw new OidcAccessDenied;
                }

                $this->ensureActive($user);

                if ($user->oidc_issuer !== null || $user->oidc_subject !== null) {
                    throw new OidcAccessDenied('auth.errors.oidc_already_bound');
                }

                $user->forceFill([
                    'oidc_issuer' => $identity->issuer,
                    'oidc_subject' => $identity->subject,
                ])->saveQuietly();

                activity('authentication')
                    ->performedOn($user)
                    ->event('oidc_binding_created')
                    ->withProperty('method', 'oidc')
                    ->log('OIDC binding created');

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw new OidcAccessDenied('auth.errors.oidc_already_bound');
        }
    }

    private function ensureActive(User $user): void
    {
        if (! $user->is_active || $user->trashed()) {
            throw new OidcAccessDenied('auth.errors.oidc_inactive_account');
        }

        if (! $user->hasAnyRole(array_column(UserRoleName::cases(), 'value'))) {
            throw new OidcAccessDenied;
        }
    }
}
