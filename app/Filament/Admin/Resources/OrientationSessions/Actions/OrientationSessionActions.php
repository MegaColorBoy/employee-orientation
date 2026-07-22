<?php

namespace App\Filament\Admin\Resources\OrientationSessions\Actions;

use App\Actions\Orientation\ReopenOrientationSession;
use App\Enums\OrientationSessionStatus;
use App\Filament\Admin\Resources\OrientationSessions\Exports\OrientationSessionExporter;
use App\Filament\Admin\Resources\OrientationSessions\Pages\ListOrientationSessions;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Notifications\Notification;

class OrientationSessionActions
{
    public static function export(): ExportAction
    {
        return ExportAction::make('export')
            ->label(__('admin.orientation_sessions.actions.export.label'))
            ->icon('heroicon-o-arrow-down-tray')
            ->exporter(OrientationSessionExporter::class)
            ->authorize('export')
            ->formats([ExportFormat::Csv])
            ->columnMapping(false)
            ->fileDisk('local')
            ->options(fn (ListOrientationSessions $livewire): array => [
                'locale' => app()->getLocale(),
                'filters' => self::exportFilters($livewire->tableFilters ?? []),
                'search_applied' => filled($livewire->tableSearch),
            ])
            ->disabled(fn (ListOrientationSessions $livewire): bool => ! $livewire->getTableQueryForExport()->exists());
    }

    public static function print(): Action
    {
        return Action::make('print')
            ->label(__('admin.orientation_sessions.actions.print.label'))
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->authorize('view')
            ->visible(fn (OrientationSession $record): bool => ! $record->trashed())
            ->url(fn (OrientationSession $record): string => route('admin.orientation-sessions.print', $record))
            ->openUrlInNewTab();
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label(__('admin.orientation_sessions.actions.reopen.label'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('admin.orientation_sessions.actions.reopen.heading'))
            ->modalDescription(__('admin.orientation_sessions.actions.reopen.description'))
            ->modalSubmitActionLabel(__('admin.orientation_sessions.actions.reopen.confirm'))
            ->authorize('reopen')
            ->visible(fn (OrientationSession $record): bool => self::canReopen($record))
            ->successNotificationTitle(__('admin.orientation_sessions.actions.reopen.success'))
            ->action(function (
                Action $action,
                OrientationSession $record,
                ReopenOrientationSession $reopen,
            ): void {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    $action->failure();

                    return;
                }

                try {
                    $reopen->handle($record, $actor);
                    $record->refresh();
                    $action->success();
                } catch (DomainException $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('admin.orientation_sessions.actions.reopen.failure_title'))
                        ->body($exception->getMessage())
                        ->send();

                    $action->failure();
                }
            });
    }

    private static function canReopen(OrientationSession $session): bool
    {
        $programme = $session->programme;

        return ! $session->trashed()
            && $session->getAttribute('status') === OrientationSessionStatus::Submitted
            && $programme instanceof OrientationProgramme
            && ! $programme->trashed()
            && $programme->isAcceptingSubmissions();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private static function exportFilters(array $filters): array
    {
        return array_filter([
            'programme_id' => data_get($filters, 'orientation_programme_id.value'),
            'department_id' => data_get($filters, 'department_id.value'),
            'status' => data_get($filters, 'status.value'),
            'trashed' => data_get($filters, 'trashed.value'),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
