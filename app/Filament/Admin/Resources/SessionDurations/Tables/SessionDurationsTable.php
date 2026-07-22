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
                    ->label('English title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title_ar')
                    ->label('Arabic title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Minutes')
                    ->placeholder('Not fixed')
                    ->sortable(),
                IconColumn::make('is_custom')
                    ->label('Custom')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('is_custom')->label('Custom duration'),
                TrashedFilter::make(),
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
