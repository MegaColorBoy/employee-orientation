<?php

namespace App\Filament\Admin\Resources\DeliveryMethods\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeliveryMethodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Delivery method details')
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
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->required(),
                ])
                ->columns(2),
        ]);
    }
}
