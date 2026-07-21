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
            Section::make('Session duration details')
                ->schema([
                    TextInput::make('title_en')
                        ->label('English title')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('title_ar')
                        ->label('Arabic title')
                        ->extraInputAttributes(['dir' => 'rtl'])
                        ->required()
                        ->maxLength(255),
                    TextInput::make('duration_minutes')
                        ->label('Duration in minutes')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->disabled(fn (Get $get): bool => (bool) $get('is_custom'))
                        ->dehydrated(fn (Get $get): bool => ! $get('is_custom')),
                    Toggle::make('is_custom')
                        ->label('Allow a custom duration')
                        ->default(false)
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set): void {
                            if ($state) {
                                $set('duration_minutes', null);
                            }
                        })
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->required(),
                ])
                ->columns(2),
        ]);
    }
}
