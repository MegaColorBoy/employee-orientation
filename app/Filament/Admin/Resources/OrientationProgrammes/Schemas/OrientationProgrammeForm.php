<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Schemas;

use App\Enums\ProgrammeStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrientationProgrammeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Programme details')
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
                    Select::make('status')
                        ->options(collect(ProgrammeStatus::cases())->mapWithKeys(
                            fn (ProgrammeStatus $status): array => [$status->value => $status->label()],
                        )->all())
                        ->default(ProgrammeStatus::Draft->value)
                        ->disabled()
                        ->dehydrated(false),
                ])
                ->columns(2),
            Section::make('Submission window')
                ->description('Both dates may remain empty while drafting, but are required before opening.')
                ->schema([
                    DateTimePicker::make('submission_opens_at')
                        ->label('Opens at')
                        ->native(false)
                        ->seconds(false)
                        ->requiredWith('submission_closes_at')
                        ->before('submission_closes_at'),
                    DateTimePicker::make('submission_closes_at')
                        ->label('Closes at')
                        ->native(false)
                        ->seconds(false)
                        ->requiredWith('submission_opens_at')
                        ->after('submission_opens_at'),
                ])
                ->columns(2),
        ]);
    }
}
