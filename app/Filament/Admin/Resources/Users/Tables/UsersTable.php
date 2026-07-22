<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Actions\UserManagementActions;
use App\Models\Department;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.tables.users.name'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('admin.tables.users.email'))
                    ->extraCellAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('username')
                    ->label(__('admin.tables.users.username'))
                    ->extraCellAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('roles.name')
                    ->label(__('admin.tables.users.role'))
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => UserRoleName::tryFrom($state)?->label() ?? $state,
                    ),
                TextColumn::make('department.title_en')
                    ->label(__('admin.tables.users.department'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->formatStateUsing(function (?string $state, User $record): ?string {
                        $department = $record->department;

                        return $department instanceof Department ? $department->localizedTitle() : null;
                    })
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admin.tables.users.active'))
                    ->boolean()
                    ->sortable(),
                IconColumn::make('local_login_enabled')
                    ->label(__('admin.tables.users.local_login'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label(__('admin.tables.users.last_login_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invitation_sent_at')
                    ->label(__('admin.tables.users.invitation_queued_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invitation_accepted_at')
                    ->label(__('admin.tables.users.invitation_accepted_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label(__('admin.tables.common.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->label(__('admin.tables.users.department'))
                    ->relationship('department', 'title_en')
                    ->getOptionLabelFromRecordUsing(
                        fn (Department $record): string => $record->localizedTitle(),
                    )
                    ->searchable()
                    ->preload(),
                SelectFilter::make('role')
                    ->label(__('admin.tables.users.role'))
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(
                        fn (Role $record): string => UserRoleName::tryFrom($record->name)?->label() ?? $record->name,
                    )
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('is_active')->label(__('admin.tables.users.active')),
                TernaryFilter::make('local_login_enabled')->label(__('admin.tables.users.local_login')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make(UserManagementActions::grouped())
                    ->label(__('admin.actions.users.more'))
                    ->icon('heroicon-m-ellipsis-vertical'),
            ]);
    }
}
