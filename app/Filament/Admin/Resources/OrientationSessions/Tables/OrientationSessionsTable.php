<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Tables;

use App\Enums\OrientationSessionStatus;
use App\Filament\Admin\Resources\OrientationSessions\Actions\OrientationSessionActions;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrientationSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('programme.title_en')
                    ->label(__('admin.orientation_sessions.fields.programme'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->formatStateUsing(function (?string $state, OrientationSession $record): string {
                        $programme = $record->programme;

                        return $programme instanceof OrientationProgramme
                            ? $programme->localizedTitle()
                            : __('admin.orientation_sessions.not_available');
                    })
                    ->searchable(['title_en', 'title_ar'])
                    ->sortable(),
                TextColumn::make('department.title_en')
                    ->label(__('admin.orientation_sessions.fields.department'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->formatStateUsing(function (?string $state, OrientationSession $record): string {
                        $department = $record->department;

                        return $department instanceof Department
                            ? $department->localizedTitle()
                            : __('admin.orientation_sessions.not_available');
                    })
                    ->searchable(['title_en', 'title_ar'])
                    ->sortable(),
                TextColumn::make('presenters')
                    ->label(__('admin.orientation_sessions.fields.presenter'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->state(fn (OrientationSession $record): string => $record->presenterNames())
                    ->placeholder(__('admin.orientation_sessions.not_available'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(function (Builder $query) use ($search): void {
                        $query->where('representative_name', 'like', "%{$search}%")
                            ->orWhereHas('presenters', fn (Builder $presenters): Builder => $presenters
                                ->where('orientation_session_presenter.presenter_name_en', 'like', "%{$search}%")
                                ->orWhere('orientation_session_presenter.presenter_name_ar', 'like', "%{$search}%")
                                ->orWhere('orientation_session_presenter.presenter_employee_id', 'like', "%{$search}%"));
                    })),
                TextColumn::make('status')
                    ->label(__('admin.orientation_sessions.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (OrientationSessionStatus $state): string => $state->label())
                    ->color(fn (OrientationSessionStatus $state): string => match ($state) {
                        OrientationSessionStatus::Draft => 'gray',
                        OrientationSessionStatus::Submitted => 'success',
                    })
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label(__('admin.orientation_sessions.fields.submitted_at'))
                    ->dateTime()
                    ->placeholder(__('admin.orientation_sessions.not_available'))
                    ->sortable(),
                TextColumn::make('session_duration_id')
                    ->label(__('admin.orientation_sessions.fields.duration'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->formatStateUsing(function (mixed $state, OrientationSession $record): string {
                        $duration = $record->sessionDuration;

                        if (! $duration instanceof SessionDuration) {
                            return __('admin.orientation_sessions.not_available');
                        }

                        return $record->custom_duration
                            ? "{$duration->localizedTitle()} ({$record->custom_duration})"
                            : $duration->localizedTitle();
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('delivery_method_id')
                    ->label(__('admin.orientation_sessions.fields.delivery_method'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->formatStateUsing(function (mixed $state, OrientationSession $record): string {
                        $method = $record->deliveryMethod;

                        return $method instanceof DeliveryMethod
                            ? $method->localizedTitle()
                            : __('admin.orientation_sessions.not_available');
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('submittedBy.name')
                    ->label(__('admin.orientation_sessions.fields.submitted_by'))
                    ->extraCellAttributes(['dir' => 'auto'])
                    ->placeholder(__('admin.orientation_sessions.not_available'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('admin.orientation_sessions.fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('orientation_programme_id')
                    ->label(__('admin.orientation_sessions.filters.programme'))
                    ->relationship(
                        'programme',
                        'title_en',
                        fn (Builder $query): Builder => $query->withoutGlobalScopes([SoftDeletingScope::class]),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (OrientationProgramme $record): string => $record->localizedTitle(),
                    )
                    ->searchable(['title_en', 'title_ar'])
                    ->preload(),
                SelectFilter::make('department_id')
                    ->label(__('admin.orientation_sessions.filters.department'))
                    ->relationship(
                        'department',
                        'title_en',
                        fn (Builder $query): Builder => $query->withoutGlobalScopes([SoftDeletingScope::class]),
                    )
                    ->getOptionLabelFromRecordUsing(
                        fn (Department $record): string => $record->localizedTitle(),
                    )
                    ->searchable(['title_en', 'title_ar'])
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('admin.orientation_sessions.filters.status'))
                    ->options(collect(OrientationSessionStatus::cases())->mapWithKeys(
                        fn (OrientationSessionStatus $status): array => [$status->value => $status->label()],
                    )->all()),
                TrashedFilter::make()
                    ->label(__('admin.orientation_sessions.filters.trashed')),
            ])
            ->recordActions([
                OrientationSessionActions::reopen(),
                OrientationSessionActions::print(),
                ViewAction::make(),
            ])
            ->toolbarActions([
                OrientationSessionActions::export(),
            ]);
    }
}
