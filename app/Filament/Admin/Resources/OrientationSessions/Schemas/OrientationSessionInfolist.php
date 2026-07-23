<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Schemas;

use App\Enums\OrientationSessionStatus;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrientationSessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.orientation_sessions.sections.session'))
                ->schema([
                    TextEntry::make('programme.title_en')
                        ->label(__('admin.orientation_sessions.fields.programme'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(function (OrientationSession $record): string {
                            $programme = $record->programme;

                            return $programme instanceof OrientationProgramme
                                ? $programme->localizedTitle()
                                : __('admin.orientation_sessions.not_available');
                        }),
                    TextEntry::make('department.title_en')
                        ->label(__('admin.orientation_sessions.fields.department'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(function (OrientationSession $record): string {
                            $department = $record->department;

                            return $department instanceof Department
                                ? $department->localizedTitle()
                                : __('admin.orientation_sessions.not_available');
                        }),
                    TextEntry::make('presenters')
                        ->label(__('admin.orientation_sessions.fields.presenter'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(fn (OrientationSession $record): string => $record->presenterNames())
                        ->placeholder(__('admin.orientation_sessions.not_available')),
                    TextEntry::make('status')
                        ->label(__('admin.orientation_sessions.fields.status'))
                        ->badge()
                        ->formatStateUsing(fn (OrientationSessionStatus $state): string => $state->label())
                        ->color(fn (OrientationSessionStatus $state): string => match ($state) {
                            OrientationSessionStatus::Draft => 'gray',
                            OrientationSessionStatus::Submitted => 'success',
                        }),
                    TextEntry::make('topics')
                        ->label(__('admin.orientation_sessions.fields.topics'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(fn (OrientationSession $record): array => preg_split('/\R/u', $record->topics ?? '') ?: [])
                        ->bulleted()
                        ->placeholder(__('admin.orientation_sessions.not_available'))
                        ->columnSpanFull(),
                    TextEntry::make('session_duration_id')
                        ->label(__('admin.orientation_sessions.fields.duration'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(function (OrientationSession $record): string {
                            $duration = $record->sessionDuration;

                            if (! $duration instanceof SessionDuration) {
                                return __('admin.orientation_sessions.not_available');
                            }

                            return $record->custom_duration
                                ? "{$duration->localizedTitle()} ({$record->custom_duration})"
                                : $duration->localizedTitle();
                        }),
                    TextEntry::make('delivery_method_id')
                        ->label(__('admin.orientation_sessions.fields.delivery_method'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(function (OrientationSession $record): string {
                            $method = $record->deliveryMethod;

                            return $method instanceof DeliveryMethod
                                ? $method->localizedTitle()
                                : __('admin.orientation_sessions.not_available');
                        }),
                ])
                ->columns(2),
            Section::make(__('admin.orientation_sessions.sections.submission'))
                ->schema([
                    TextEntry::make('submittedBy.name')
                        ->label(__('admin.orientation_sessions.fields.submitted_by'))
                        ->extraAttributes(['dir' => 'auto'])
                        ->state(function (OrientationSession $record): string {
                            $submitter = $record->submittedBy;

                            return $submitter instanceof User
                                ? $submitter->name
                                : __('admin.orientation_sessions.not_available');
                        }),
                    TextEntry::make('submitted_at')
                        ->label(__('admin.orientation_sessions.fields.submitted_at'))
                        ->dateTime()
                        ->placeholder(__('admin.orientation_sessions.not_available')),
                    TextEntry::make('created_at')
                        ->label(__('admin.orientation_sessions.fields.created_at'))
                        ->dateTime(),
                    TextEntry::make('updated_at')
                        ->label(__('admin.orientation_sessions.fields.updated_at'))
                        ->dateTime(),
                    TextEntry::make('deleted_at')
                        ->label(__('admin.orientation_sessions.fields.deleted_at'))
                        ->dateTime()
                        ->placeholder(__('admin.orientation_sessions.not_available')),
                ])
                ->columns(2),
        ]);
    }
}
