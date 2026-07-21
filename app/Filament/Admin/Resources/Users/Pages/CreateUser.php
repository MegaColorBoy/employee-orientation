<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private UserRoleName $selectedRole;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedRole = UserRoleName::from($data['role']);
        Gate::authorize('assignRole', [new User, $this->selectedRole]);

        unset($data['role']);

        if ($this->selectedRole !== UserRoleName::DepartmentRepresentative) {
            $data['department_id'] = null;
        }

        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $user = $this->getRecord();

        assert($user instanceof User);

        $user->syncRoles([$this->selectedRole->value]);

        $actor = auth()->user();

        if ($actor instanceof User) {
            activity('users')
                ->causedBy($actor)
                ->performedOn($user)
                ->event('user_created')
                ->withProperties([
                    'role' => $this->selectedRole->value,
                    'department_id' => $user->department_id,
                ])
                ->log('User created');
        }
    }
}
