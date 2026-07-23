<?php

namespace App\Filament\Admin\Resources\Presenters;

use App\Filament\Admin\Resources\Presenters\Pages\CreatePresenter;
use App\Filament\Admin\Resources\Presenters\Pages\EditPresenter;
use App\Filament\Admin\Resources\Presenters\Pages\ListPresenters;
use App\Filament\Admin\Resources\Presenters\Schemas\PresenterForm;
use App\Filament\Admin\Resources\Presenters\Tables\PresentersTable;
use App\Models\Presenter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PresenterResource extends Resource
{
    protected static ?string $model = Presenter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'name_en';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.presenters.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.presenters.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.presenters.plural');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof Presenter ? $record->localizedName() : null;
    }

    public static function form(Schema $schema): Schema
    {
        return PresenterForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PresentersTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPresenters::route('/'),
            'create' => CreatePresenter::route('/create'),
            'edit' => EditPresenter::route('/{record}/edit'),
        ];
    }
}
