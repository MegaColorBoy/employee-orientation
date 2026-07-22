<?php

namespace App\Filament\Admin\Resources\DeliveryMethods;

use App\Filament\Admin\Resources\DeliveryMethods\Pages\CreateDeliveryMethod;
use App\Filament\Admin\Resources\DeliveryMethods\Pages\EditDeliveryMethod;
use App\Filament\Admin\Resources\DeliveryMethods\Pages\ListDeliveryMethods;
use App\Filament\Admin\Resources\DeliveryMethods\Schemas\DeliveryMethodForm;
use App\Filament\Admin\Resources\DeliveryMethods\Tables\DeliveryMethodsTable;
use App\Models\DeliveryMethod;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeliveryMethodResource extends Resource
{
    protected static ?string $model = DeliveryMethod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.delivery_methods.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.delivery_methods.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.delivery_methods.plural');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof DeliveryMethod ? $record->localizedTitle() : null;
    }

    public static function form(Schema $schema): Schema
    {
        return DeliveryMethodForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeliveryMethodsTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeliveryMethods::route('/'),
            'create' => CreateDeliveryMethod::route('/create'),
            'edit' => EditDeliveryMethod::route('/{record}/edit'),
        ];
    }
}
