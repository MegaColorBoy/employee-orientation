<?php

namespace App\Filament\Admin\Resources\Departments\Tables;

use App\Models\Department;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('title_en')
            ->columns([
                TextColumn::make('title_en')
                    ->label(__('admin.tables.common.title_en'))
                    ->extraCellAttributes(['dir' => 'ltr'])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title_ar')
                    ->label(__('admin.tables.common.title_ar'))
                    ->extraCellAttributes(['dir' => 'rtl'])
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admin.tables.common.active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('updater.name')
                    ->label(__('admin.tables.common.updated_by'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('admin.tables.common.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.tables.common.active')),
                TrashedFilter::make()->label(__('admin.tables.common.trashed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(fn (Department $record) => $record->update(['updated_by' => auth()->id()])),
                RestoreAction::make()
                    ->after(fn (Department $record) => $record->update(['updated_by' => auth()->id()])),
            ]);
    }
}
