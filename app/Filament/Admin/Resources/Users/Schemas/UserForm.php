<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Enums\UserRoleName;
use App\Models\Department;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account details')
                ->description('Create a local account and assign its application access.')
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('username')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    Select::make('role')
                        ->options(self::roleOptions(...))
                        ->afterStateHydrated(function (Select $component, ?User $record): void {
                            if ($record) {
                                $component->state($record->getRoleNames()->first());
                            }
                        })
                        ->live()
                        ->required(),
                    Select::make('department_id')
                        ->relationship('department', 'title_en')
                        ->getOptionLabelFromRecordUsing(
                            fn (Department $record): string => $record->localizedTitle(),
                        )
                        ->searchable(['title_en', 'title_ar'])
                        ->preload()
                        ->required(fn (Get $get): bool => $get('role') === UserRoleName::DepartmentRepresentative->value),
                    Toggle::make('is_active')
                        ->default(true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->required(),
                    Toggle::make('local_login_enabled')
                        ->default(true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->required(),
                ])
                ->columns(2),
            Section::make('Local password')
                ->description('Generate a temporary password or enter one manually. Invitation email is sent separately.')
                ->visibleOn(['create', 'edit'])
                ->schema([
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->rules([Password::default()])
                        ->confirmed()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->suffixAction(
                            Action::make('generatePassword')
                                ->label('Generate password')
                                ->icon('heroicon-m-arrow-path')
                                ->action(function (Set $set): void {
                                    $password = str()->password(20);

                                    $set('password', $password);
                                    $set('password_confirmation', $password);
                                }),
                        ),
                    TextInput::make('password_confirmation')
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->required(fn (Get $get, string $operation): bool => $operation === 'create' || filled($get('password')))
                        ->dehydrated(false),
                ])
                ->columns(2),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function roleOptions(): array
    {
        $user = auth()->user();
        $roles = $user instanceof User && $user->hasRole(UserRoleName::SuperAdmin->value)
            ? UserRoleName::cases()
            : [UserRoleName::DepartmentRepresentative];

        return collect($roles)->mapWithKeys(
            fn (UserRoleName $role): array => [$role->value => $role->label()],
        )->all();
    }
}
