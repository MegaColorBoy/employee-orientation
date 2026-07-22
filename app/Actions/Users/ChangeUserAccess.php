<?php

namespace App\Actions\Users;

use App\Enums\UserRoleName;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeUserAccess
{
    public function activate(User $target, User $actor): User
    {
        return $this->changeBoolean($target, $actor, 'activate', 'is_active', true, 'user_activated');
    }

    public function deactivate(User $target, User $actor): User
    {
        Gate::forUser($actor)->authorize('deactivate', $target);

        return DB::transaction(function () use ($target, $actor): User {
            User::role(UserRoleName::SuperAdmin->value)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            $user = $this->lockUser($target);
            Gate::forUser($actor)->authorize('deactivate', $user);

            return $this->applyBoolean($user, $actor, 'is_active', false, 'user_deactivated');
        }, 3);
    }

    public function enableLocalLogin(User $target, User $actor): User
    {
        return $this->changeBoolean(
            $target,
            $actor,
            'enableLocalLogin',
            'local_login_enabled',
            true,
            'user_local_login_enabled',
        );
    }

    public function disableLocalLogin(User $target, User $actor): User
    {
        return $this->changeBoolean(
            $target,
            $actor,
            'disableLocalLogin',
            'local_login_enabled',
            false,
            'user_local_login_disabled',
        );
    }

    public function resetOidcBinding(User $target, User $actor): User
    {
        Gate::forUser($actor)->authorize('resetOidcBinding', $target);

        return DB::transaction(function () use ($target, $actor): User {
            $user = $this->lockUser($target);
            Gate::forUser($actor)->authorize('resetOidcBinding', $user);

            if ($user->oidc_issuer === null && $user->oidc_subject === null) {
                throw new DomainException(__('admin.exceptions.users.no_oidc_binding'));
            }

            $user->forceFill([
                'oidc_issuer' => null,
                'oidc_subject' => null,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit($user, $actor, 'user_oidc_binding_reset');

            return $user->refresh();
        }, 3);
    }

    private function changeBoolean(
        User $target,
        User $actor,
        string $ability,
        string $attribute,
        bool $value,
        string $event,
    ): User {
        Gate::forUser($actor)->authorize($ability, $target);

        return DB::transaction(function () use ($target, $actor, $ability, $attribute, $value, $event): User {
            $user = $this->lockUser($target);
            Gate::forUser($actor)->authorize($ability, $user);

            return $this->applyBoolean($user, $actor, $attribute, $value, $event);
        }, 3);
    }

    private function applyBoolean(User $user, User $actor, string $attribute, bool $value, string $event): User
    {
        if ((bool) $user->getAttribute($attribute) === $value) {
            throw new DomainException(__('admin.exceptions.users.state_already_applied'));
        }

        $user->forceFill([
            $attribute => $value,
            'updated_by' => $actor->getKey(),
        ])->save();

        $this->audit($user, $actor, $event, [$attribute => $value]);

        return $user->refresh();
    }

    private function lockUser(User $target): User
    {
        return User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  array<string, bool>  $properties
     */
    private function audit(User $user, User $actor, string $event, array $properties = []): void
    {
        activity('users')
            ->causedBy($actor)
            ->performedOn($user)
            ->event($event)
            ->withProperties($properties)
            ->log(str_replace('_', ' ', ucfirst($event)));
    }
}
