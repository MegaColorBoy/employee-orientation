<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes;

use App\Filament\Admin\Resources\OrientationProgrammes\Pages\CreateOrientationProgramme;
use App\Filament\Admin\Resources\OrientationProgrammes\Pages\EditOrientationProgramme;
use App\Filament\Admin\Resources\OrientationProgrammes\Pages\ListOrientationProgrammes;
use App\Filament\Admin\Resources\OrientationProgrammes\Schemas\OrientationProgrammeForm;
use App\Filament\Admin\Resources\OrientationProgrammes\Tables\OrientationProgrammesTable;
use App\Models\OrientationProgramme;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrientationProgrammeResource extends Resource
{
    protected static ?string $model = OrientationProgramme::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.programmes.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.programmes.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.programmes.plural');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof OrientationProgramme ? $record->localizedTitle() : null;
    }

    public static function form(Schema $schema): Schema
    {
        return OrientationProgrammeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrientationProgrammesTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrientationProgrammes::route('/'),
            'create' => CreateOrientationProgramme::route('/create'),
            'edit' => EditOrientationProgramme::route('/{record}/edit'),
        ];
    }
}
