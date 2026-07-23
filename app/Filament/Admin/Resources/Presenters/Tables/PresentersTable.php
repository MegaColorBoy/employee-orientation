<?php

namespace App\Filament\Admin\Resources\Presenters\Tables;

use App\Models\Presenter;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PresentersTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')
            ->columns([
                TextColumn::make('employee_id')->label(__('admin.tables.presenters.employee_id'))->searchable()->sortable(),
                TextColumn::make('name_en')->label(__('admin.tables.presenters.name_en'))->searchable()->sortable()->extraCellAttributes(['dir' => 'ltr']),
                TextColumn::make('name_ar')->label(__('admin.tables.presenters.name_ar'))->searchable()->sortable()->extraCellAttributes(['dir' => 'rtl']),
                TextColumn::make('email')->label(__('admin.tables.presenters.email'))->searchable()->extraCellAttributes(['dir' => 'ltr']),
                IconColumn::make('is_active')->label(__('admin.tables.common.active'))->boolean()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.tables.common.active')),
                TrashedFilter::make()->label(__('admin.tables.common.trashed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(fn (Presenter $record) => $record->update(['is_active' => false, 'updated_by' => auth()->id()])),
                RestoreAction::make()->after(fn (Presenter $record) => $record->update(['updated_by' => auth()->id()])),
            ]);
    }
}
