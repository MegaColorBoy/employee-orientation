<?php

namespace App\Filament\Admin\Resources\Departments\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.forms.departments.sections.details'))
                ->description(__('admin.forms.departments.descriptions.details'))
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
                    Toggle::make('is_active')
                        ->label(__('admin.forms.common.fields.is_active'))
                        ->helperText(__('admin.forms.departments.helpers.is_active'))
                        ->default(true)
                        ->required()
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }
}
