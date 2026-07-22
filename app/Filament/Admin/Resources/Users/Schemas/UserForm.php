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
            Section::make(__('admin.forms.users.sections.identity'))
                ->description(__('admin.forms.users.descriptions.identity'))
                ->schema([
                    TextInput::make('name')
                        ->label(__('admin.forms.users.fields.name'))
                        ->helperText(__('admin.forms.users.helpers.name'))
                        ->extraInputAttributes(['dir' => 'auto'])
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('username')
                        ->label(__('admin.forms.users.fields.username'))
                        ->helperText(__('admin.forms.users.helpers.username'))
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                    TextInput::make('email')
                        ->label(__('admin.forms.users.fields.email'))
                        ->helperText(__('admin.forms.users.helpers.email'))
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                ])
                ->columns(2),
            Section::make(__('admin.forms.users.sections.access'))
                ->description(__('admin.forms.users.descriptions.access'))
                ->schema([
                    Select::make('role')
                        ->label(__('admin.forms.users.fields.role'))
                        ->helperText(__('admin.forms.users.helpers.role'))
                        ->options(self::roleOptions(...))
                        ->afterStateHydrated(function (Select $component, ?User $record): void {
                            if ($record) {
                                $component->state($record->getRoleNames()->first());
                            }
                        })
                        ->live()
                        ->required(),
                    Select::make('department_id')
                        ->label(__('admin.forms.users.fields.department'))
                        ->helperText(__('admin.forms.users.helpers.department'))
                        ->relationship('department', 'title_en')
                        ->getOptionLabelFromRecordUsing(
                            fn (Department $record): string => $record->localizedTitle(),
                        )
                        ->searchable(['title_en', 'title_ar'])
                        ->preload()
                        ->visible(fn (Get $get): bool => $get('role') === UserRoleName::DepartmentRepresentative->value)
                        ->required(fn (Get $get): bool => $get('role') === UserRoleName::DepartmentRepresentative->value),
                ])
                ->columns(2),
            Section::make(__('admin.forms.users.sections.account_access'))
                ->description(__('admin.forms.users.descriptions.account_access'))
                ->schema([
                    Toggle::make('is_active')
                        ->label(__('admin.forms.users.fields.is_active'))
                        ->helperText(fn (string $operation): string => $operation === 'edit'
                            ? __('admin.forms.users.helpers.is_active_edit')
                            : __('admin.forms.users.helpers.is_active_create'))
                        ->default(true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->required(),
                    Toggle::make('local_login_enabled')
                        ->label(__('admin.forms.users.fields.local_login_enabled'))
                        ->helperText(fn (string $operation): string => $operation === 'edit'
                            ? __('admin.forms.users.helpers.local_login_edit')
                            : __('admin.forms.users.helpers.local_login_create'))
                        ->default(true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->required(),
                ])
                ->columns(2),
            Section::make(__('admin.forms.users.sections.password'))
                ->description(__('admin.forms.users.descriptions.password'))
                ->visibleOn(['create', 'edit'])
                ->schema([
                    TextInput::make('password')
                        ->label(__('admin.forms.users.fields.password'))
                        ->helperText(fn (string $operation): string => $operation === 'edit'
                            ? __('admin.forms.users.helpers.password_edit')
                            : __('admin.forms.users.helpers.password_create'))
                        ->password()
                        ->revealable()
                        ->autocomplete('new-password')
                        ->rules([Password::default()])
                        ->confirmed()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->suffixAction(
                            Action::make('generatePassword')
                                ->label(__('admin.forms.users.actions.generate_password'))
                                ->icon('heroicon-m-arrow-path')
                                ->action(function (Set $set): void {
                                    $password = str()->password(20);

                                    $set('password', $password);
                                    $set('password_confirmation', $password);
                                }),
                        ),
                    TextInput::make('password_confirmation')
                        ->label(__('admin.forms.users.fields.password_confirmation'))
                        ->helperText(__('admin.forms.users.helpers.password_confirmation'))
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
