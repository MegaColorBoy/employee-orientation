<?php

namespace App\Filament\Admin\Resources\DeliveryMethods\Tables;

use App\Models\DeliveryMethod;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class DeliveryMethodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->afterReordering(function (array $order): void {
                DeliveryMethod::query()->whereKey($order)->update(['updated_by' => auth()->id()]);

                if (($actor = auth()->user()) instanceof User) {
                    activity('delivery_method')
                        ->causedBy($actor)
                        ->event('delivery_methods_reordered')
                        ->withProperty('record_ids', $order)
                        ->log('Delivery methods reordered');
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
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(fn (DeliveryMethod $record) => $record->update(['updated_by' => auth()->id()])),
                RestoreAction::make()
                    ->after(fn (DeliveryMethod $record) => $record->update(['updated_by' => auth()->id()])),
            ]);
    }
}
