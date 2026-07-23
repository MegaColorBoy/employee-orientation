<?php

namespace App\Filament\Admin\Resources\OperationalRecipients\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OperationalRecipientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.forms.operational_recipients.sections.details'))
                ->description(__('admin.forms.operational_recipients.descriptions.details'))
                ->schema([
                    TextInput::make('email')->label(__('admin.forms.operational_recipients.fields.email'))
                        ->mutateStateForValidationUsing(fn (mixed $state): string => mb_strtolower(trim((string) $state)))
                        ->dehydrateStateUsing(fn (mixed $state): string => mb_strtolower(trim((string) $state)))
                        ->email()->required()->maxLength(255)->unique(ignoreRecord: true)->extraInputAttributes(['dir' => 'ltr']),
                    Toggle::make('is_active')->label(__('admin.forms.common.fields.is_active'))
                        ->helperText(__('admin.forms.operational_recipients.helpers.is_active'))->default(true)->required(),
                ])->columns(2),
        ]);
    }
}
