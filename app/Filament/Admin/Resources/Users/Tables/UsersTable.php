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

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('username')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => UserRoleName::tryFrom($state)?->label() ?? $state,
                    ),
                TextColumn::make('department.title_en')
                    ->label('Department')
                    ->formatStateUsing(function (?string $state, User $record): ?string {
                        $department = $record->department;

                        return $department instanceof Department ? $department->localizedTitle() : null;
                    })
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                IconColumn::make('local_login_enabled')
                    ->label('Local login')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invitation_sent_at')
                    ->label('Invitation queued')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invitation_accepted_at')
                    ->label('Invitation accepted')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('department')
                    ->relationship('department', 'title_en')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('role')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload(),
                TernaryFilter::make('is_active'),
                TernaryFilter::make('local_login_enabled'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make(UserManagementActions::grouped())
                    ->label('More actions')
                    ->icon('heroicon-m-ellipsis-vertical'),
            ]);
    }
}
