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
            Section::make(__('admin.forms.programmes.sections.details'))
                ->description(__('admin.forms.programmes.descriptions.details'))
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
                    Select::make('status')
                        ->label(__('admin.forms.programmes.fields.status'))
                        ->helperText(__('admin.forms.programmes.helpers.status'))
                        ->options(collect(ProgrammeStatus::cases())->mapWithKeys(
                            fn (ProgrammeStatus $status): array => [$status->value => $status->label()],
                        )->all())
                        ->default(ProgrammeStatus::Draft->value)
                        ->disabled()
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make(__('admin.forms.programmes.sections.submission_window'))
                ->description(__('admin.forms.programmes.descriptions.submission_window'))
                ->schema([
                    DateTimePicker::make('submission_opens_at')
                        ->label(__('admin.forms.programmes.fields.submission_opens_at'))
                        ->helperText(__('admin.forms.programmes.helpers.submission_opens_at'))
                        ->native(false)
                        ->seconds(false)
                        ->requiredWith('submission_closes_at')
                        ->before('submission_closes_at'),
                    DateTimePicker::make('submission_closes_at')
                        ->label(__('admin.forms.programmes.fields.submission_closes_at'))
                        ->helperText(__('admin.forms.programmes.helpers.submission_closes_at'))
                        ->native(false)
                        ->seconds(false)
                        ->requiredWith('submission_opens_at')
                        ->after('submission_opens_at'),
                ])
                ->columns(2),
        ]);
    }
}
