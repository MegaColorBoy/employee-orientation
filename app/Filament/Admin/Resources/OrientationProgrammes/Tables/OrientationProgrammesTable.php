<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Tables;

use App\Enums\ProgrammeStatus;
use App\Filament\Admin\Resources\OrientationProgrammes\Actions\ProgrammeLifecycleActions;
use App\Models\OrientationProgramme;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class OrientationProgrammesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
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
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('admin.tables.programmes.status'))
                    ->badge()
                    ->formatStateUsing(fn (ProgrammeStatus $state): string => $state->label())
                    ->color(fn (ProgrammeStatus $state): string => match ($state) {
                        ProgrammeStatus::Draft => 'gray',
                        ProgrammeStatus::Open => 'success',
                        ProgrammeStatus::Closed => 'warning',
                        ProgrammeStatus::Archived => 'info',
                    })
                    ->sortable(),
                TextColumn::make('submission_opens_at')
                    ->label(__('admin.tables.programmes.opens'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('submission_closes_at')
                    ->label(__('admin.tables.programmes.closes'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('admin.tables.common.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.tables.programmes.status'))
                    ->options(collect(ProgrammeStatus::cases())->mapWithKeys(
                        fn (ProgrammeStatus $status): array => [$status->value => $status->label()],
                    )->all()),
                TrashedFilter::make()->label(__('admin.tables.common.trashed')),
            ])
            ->recordActions([
                ProgrammeLifecycleActions::open(),
                ProgrammeLifecycleActions::revertToDraft(),
                ProgrammeLifecycleActions::close(),
                ProgrammeLifecycleActions::archive(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(fn (OrientationProgramme $record) => $record->update(['updated_by' => auth()->id()])),
                RestoreAction::make()
                    ->after(fn (OrientationProgramme $record) => $record->update(['updated_by' => auth()->id()])),
            ]);
    }
}
