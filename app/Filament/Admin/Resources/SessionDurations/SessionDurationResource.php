<?php

namespace App\Filament\Admin\Resources\SessionDurations;

use App\Filament\Admin\Resources\SessionDurations\Pages\CreateSessionDuration;
use App\Filament\Admin\Resources\SessionDurations\Pages\EditSessionDuration;
use App\Filament\Admin\Resources\SessionDurations\Pages\ListSessionDurations;
use App\Filament\Admin\Resources\SessionDurations\Schemas\SessionDurationForm;
use App\Filament\Admin\Resources\SessionDurations\Tables\SessionDurationsTable;
use App\Models\SessionDuration;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SessionDurationResource extends Resource
{
    protected static ?string $model = SessionDuration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.session_durations.plural');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.session_durations.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.session_durations.plural');
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof SessionDuration ? $record->localizedTitle() : null;
    }

    public static function form(Schema $schema): Schema
    {
        return SessionDurationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SessionDurationsTable::configure($table);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSessionDurations::route('/'),
            'create' => CreateSessionDuration::route('/create'),
            'edit' => EditSessionDuration::route('/{record}/edit'),
        ];
    }
}
