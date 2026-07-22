<?php

namespace App\Actions\Users;

use App\Enums\UserRoleName;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteUser
{
    public function handle(User $target, User $actor): bool
    {
        Gate::forUser($actor)->authorize('delete', $target);

        return DB::transaction(function () use ($target, $actor): bool {
            User::role(UserRoleName::SuperAdmin->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $user = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('delete', $user);

            if (! $user->delete()) {
                return false;
            }

            activity('users')
                ->causedBy($actor)
                ->performedOn($user)
                ->event('user_deleted')
                ->log('User deleted');

            return true;
        }, 3);
    }
}
