<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Actions\UserManagementActions;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = auth()->user();
        assert($record instanceof User);
        assert($actor instanceof User);
        $selectedRole = UserRoleName::from($data['role']);
        $passwordChanged = filled($data['password'] ?? null);
        unset($data['role']);

        if ($selectedRole !== UserRoleName::DepartmentRepresentative) {
            $data['department_id'] = null;
        }

        return DB::transaction(function () use ($record, $actor, $selectedRole, $passwordChanged, $data): User {
            User::role(UserRoleName::SuperAdmin->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $user = User::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $user);
            Gate::forUser($actor)->authorize('assignRole', [$user, $selectedRole]);

            $previousRole = $user->getRoleNames()->first();
            $original = $user->only(['name', 'username', 'email', 'department_id']);
            $user->fill([...$data, 'updated_by' => $actor->getKey()])->save();
            $user->syncRoles([$selectedRole->value]);

            $changedFields = collect($original)
                ->filter(fn (mixed $value, string $attribute): bool => $value !== $user->getAttribute($attribute))
                ->keys()
                ->values()
                ->all();

            if ($previousRole !== $selectedRole->value) {
                $changedFields[] = 'role';

                activity('users')
                    ->causedBy($actor)
                    ->performedOn($user)
                    ->event('user_role_changed')
                    ->withProperties(['old' => $previousRole, 'new' => $selectedRole->value])
                    ->log('User role changed');
            }

            if ($passwordChanged) {
                $changedFields[] = 'password';

                activity('users')
                    ->causedBy($actor)
                    ->performedOn($user)
                    ->event('user_password_changed_by_administrator')
                    ->log('User password changed by administrator');
            }

            if ($changedFields !== []) {
                activity('users')
                    ->causedBy($actor)
                    ->performedOn($user)
                    ->event('user_updated')
                    ->withProperty('changed_fields', $changedFields)
                    ->log('User updated');
            }

            return $user->refresh();
        }, 3);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ActionGroup::make(UserManagementActions::grouped())
                ->label(__('admin.actions.users.more'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->button(),
        ];
    }
}
