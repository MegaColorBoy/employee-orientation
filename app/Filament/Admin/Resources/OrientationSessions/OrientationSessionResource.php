<?php

namespace App\Filament\Admin\Resources\OrientationSessions;

use App\Filament\Admin\Resources\OrientationSessions\Pages\ListOrientationSessions;
use App\Filament\Admin\Resources\OrientationSessions\Pages\ViewOrientationSession;
use App\Filament\Admin\Resources\OrientationSessions\Schemas\OrientationSessionInfolist;
use App\Filament\Admin\Resources\OrientationSessions\Tables\OrientationSessionsTable;
use App\Models\OrientationSession;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class OrientationSessionResource extends Resource
{
    protected static ?string $model = OrientationSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'representative_name';

    public static function getNavigationLabel(): string
    {
        return __('admin.orientation_sessions.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.orientation_sessions.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.orientation_sessions.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof OrientationSession) {
            return parent::getRecordTitle($record);
        }

        return new HtmlString('<bdi dir="auto">'.e($record->representative_name).'</bdi>');
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrientationSessionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrientationSessionsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'programme',
            'department',
            'sessionDuration',
            'deliveryMethod',
            'submittedBy',
        ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrientationSessions::route('/'),
            'view' => ViewOrientationSession::route('/{record}'),
        ];
    }
}
