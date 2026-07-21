<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Actions\UserManagementActions;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    private UserRoleName $selectedRole;

    private ?string $previousRole = null;

    /** @var array<string, array{old: mixed, new: mixed}> */
    private array $auditableChanges = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = $this->getRecord();

        assert($user instanceof User);

        $this->previousRole = $user->getRoleNames()->first();
        $this->selectedRole = UserRoleName::from($data['role']);
        Gate::authorize('assignRole', [$user, $this->selectedRole]);

        if ($this->selectedRole !== UserRoleName::DepartmentRepresentative) {
            $data['department_id'] = null;
        }

        unset($data['role']);

        foreach (['name', 'username', 'email', 'department_id'] as $attribute) {
            $newValue = $data[$attribute] ?? null;
            $oldValue = $user->getAttribute($attribute);

            if ($oldValue !== $newValue) {
                $this->auditableChanges[$attribute] = ['old' => $oldValue, 'new' => $newValue];
            }
        }

        $data['updated_by'] = auth()->id();

        return $data;
    }

    protected function afterSave(): void
    {
        $user = $this->getRecord();

        assert($user instanceof User);

        $user->syncRoles([$this->selectedRole->value]);

        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        if ($this->previousRole !== $this->selectedRole->value) {
            activity('users')
                ->causedBy($actor)
                ->performedOn($user)
                ->event('user_role_changed')
                ->withProperties([
                    'old' => $this->previousRole,
                    'new' => $this->selectedRole->value,
                ])
                ->log('User role changed');

            $this->auditableChanges['role'] = [
                'old' => $this->previousRole,
                'new' => $this->selectedRole->value,
            ];
        }

        if ($this->auditableChanges !== []) {
            activity('users')
                ->causedBy($actor)
                ->performedOn($user)
                ->event('user_updated')
                ->withProperties($this->auditableChanges)
                ->log('User updated');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ActionGroup::make(UserManagementActions::grouped())
                ->label('More actions')
                ->icon('heroicon-m-ellipsis-vertical')
                ->button(),
        ];
    }
}
