<?php

namespace App\Filament\Admin\Resources\SessionDurations\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SessionDurationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.forms.session_durations.sections.details'))
                ->description(__('admin.forms.session_durations.descriptions.details'))
                ->schema([
                    TextInput::make('title_en')
                        ->label(__('admin.forms.common.fields.title_en'))
                        ->helperText(__('admin.forms.common.helpers.title_en'))
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->required()
                        ->maxLength(255),
                    TextInput::make('title_ar')
                        ->label(__('admin.forms.common.fields.title_ar'))
                        ->helperText(__('admin.forms.common.helpers.title_ar'))
                        ->extraInputAttributes(['dir' => 'rtl'])
                        ->required()
                        ->maxLength(255),
                    Toggle::make('is_custom')
                        ->label(__('admin.forms.session_durations.fields.is_custom'))
                        ->helperText(__('admin.forms.session_durations.helpers.is_custom'))
                        ->default(false)
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set): void {
                            if ($state) {
                                $set('duration_minutes', null);
                            }
                        })
                        ->required(),
                    TextInput::make('duration_minutes')
                        ->label(__('admin.forms.session_durations.fields.duration_minutes'))
                        ->helperText(fn (Get $get): string => $get('is_custom')
                            ? __('admin.forms.session_durations.helpers.duration_disabled')
                            : __('admin.forms.session_durations.helpers.duration_minutes'))
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->suffix(__('admin.forms.session_durations.fields.minutes'))
                        ->disabled(fn (Get $get): bool => (bool) $get('is_custom'))
                        ->dehydrated(fn (Get $get): bool => ! $get('is_custom')),
                    Toggle::make('is_active')
                        ->label(__('admin.forms.common.fields.is_active'))
                        ->helperText(__('admin.forms.session_durations.helpers.is_active'))
                        ->default(true)
                        ->required()
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }
}
