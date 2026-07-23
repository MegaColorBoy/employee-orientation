<?php

namespace App\Filament\Admin\Resources\OperationalRecipients\Tables;

use App\Models\OperationalRecipient;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class OperationalRecipientsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('email')->columns([
            TextColumn::make('email')->label(__('admin.tables.operational_recipients.email'))->searchable()->sortable()->extraCellAttributes(['dir' => 'ltr']),
            IconColumn::make('is_active')->label(__('admin.tables.common.active'))->boolean()->sortable(),
            TextColumn::make('updated_at')->label(__('admin.tables.common.updated_at'))->dateTime()->sortable(),
        ])->filters([
            TernaryFilter::make('is_active')->label(__('admin.tables.common.active')),
            TrashedFilter::make()->label(__('admin.tables.common.trashed')),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make()->before(fn (OperationalRecipient $record) => $record->update(['is_active' => false, 'updated_by' => auth()->id()])),
            RestoreAction::make()->after(fn (OperationalRecipient $record) => $record->update(['updated_by' => auth()->id()])),
        ]);
    }
}
