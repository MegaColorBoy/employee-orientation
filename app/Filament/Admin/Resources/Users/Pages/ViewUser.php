<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\Actions\UserManagementActions;
use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ActionGroup::make(UserManagementActions::grouped())
                ->label(__('admin.actions.users.more'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->button(),
        ];
    }
}
