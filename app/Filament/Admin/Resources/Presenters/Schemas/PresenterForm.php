<?php

namespace App\Filament\Admin\Resources\Presenters\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PresenterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.forms.presenters.sections.details'))
                ->description(__('admin.forms.presenters.descriptions.details'))
                ->schema([
                    TextInput::make('employee_id')
                        ->label(__('admin.forms.presenters.fields.employee_id'))
                        ->helperText(__('admin.forms.presenters.helpers.employee_id'))
                        ->mutateStateForValidationUsing(fn (mixed $state): string => mb_strtoupper(trim((string) $state)))
                        ->dehydrateStateUsing(fn (mixed $state): string => mb_strtoupper(trim((string) $state)))
                        ->required()->maxLength(255)->regex('/^[A-Za-z0-9_\/-]+$/')->unique(ignoreRecord: true),
                    TextInput::make('name_en')
                        ->label(__('admin.forms.presenters.fields.name_en'))
                        ->extraInputAttributes(['dir' => 'ltr'])->required()->maxLength(255),
                    TextInput::make('name_ar')
                        ->label(__('admin.forms.presenters.fields.name_ar'))
                        ->extraInputAttributes(['dir' => 'rtl'])->required()->maxLength(255),
                    TextInput::make('email')
                        ->label(__('admin.forms.presenters.fields.email'))
                        ->mutateStateForValidationUsing(fn (mixed $state): ?string => filled($state) ? mb_strtolower(trim((string) $state)) : null)
                        ->dehydrateStateUsing(fn (mixed $state): ?string => filled($state) ? mb_strtolower(trim((string) $state)) : null)
                        ->email()->maxLength(255),
                    Toggle::make('is_active')
                        ->label(__('admin.forms.common.fields.is_active'))
                        ->helperText(__('admin.forms.presenters.helpers.is_active'))
                        ->default(true)->required()->columnSpanFull(),
                ])->columns(2),
        ]);
    }
}
