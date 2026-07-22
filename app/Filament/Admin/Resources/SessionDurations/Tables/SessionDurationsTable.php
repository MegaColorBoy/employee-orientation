<?php

namespace App\Filament\Admin\Resources\SessionDurations\Tables;

use App\Models\SessionDuration;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class SessionDurationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->afterReordering(function (array $order): void {
                SessionDuration::query()->whereKey($order)->update(['updated_by' => auth()->id()]);

                if (($actor = auth()->user()) instanceof User) {
                    activity('session_duration')
                        ->causedBy($actor)
                        ->event('session_durations_reordered')
                        ->withProperty('record_ids', $order)
                        ->log('Session durations reordered');
                }
            })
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
                TextColumn::make('duration_minutes')
                    ->label(__('admin.tables.session_durations.minutes'))
                    ->placeholder(__('admin.tables.session_durations.not_fixed'))
                    ->sortable(),
                IconColumn::make('is_custom')
                    ->label(__('admin.tables.session_durations.custom'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('admin.tables.common.active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label(__('admin.tables.common.order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('admin.tables.common.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.tables.common.active')),
                TernaryFilter::make('is_custom')->label(__('admin.tables.session_durations.custom_duration')),
                TrashedFilter::make()->label(__('admin.tables.common.trashed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(fn (SessionDuration $record) => $record->update(['updated_by' => auth()->id()])),
                RestoreAction::make()
                    ->after(fn (SessionDuration $record) => $record->update(['updated_by' => auth()->id()])),
            ]);
    }
}
