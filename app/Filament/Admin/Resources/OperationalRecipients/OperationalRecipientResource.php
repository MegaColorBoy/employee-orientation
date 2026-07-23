<?php

namespace App\Filament\Admin\Resources\OperationalRecipients;

use App\Filament\Admin\Resources\OperationalRecipients\Pages\CreateOperationalRecipient;
use App\Filament\Admin\Resources\OperationalRecipients\Pages\EditOperationalRecipient;
use App\Filament\Admin\Resources\OperationalRecipients\Pages\ListOperationalRecipients;
use App\Filament\Admin\Resources\OperationalRecipients\Schemas\OperationalRecipientForm;
use App\Filament\Admin\Resources\OperationalRecipients\Tables\OperationalRecipientsTable;
use App\Models\OperationalRecipient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class OperationalRecipientResource extends Resource
{
    protected static ?string $model = OperationalRecipient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.operational_recipients.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.operational_recipients.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.operational_recipients.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return OperationalRecipientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperationalRecipientsTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperationalRecipients::route('/'),
            'create' => CreateOperationalRecipient::route('/create'),
            'edit' => EditOperationalRecipient::route('/{record}/edit'),
        ];
    }
}
