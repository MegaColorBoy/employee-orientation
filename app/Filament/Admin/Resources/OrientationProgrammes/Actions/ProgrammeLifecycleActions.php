<?php

namespace App\Filament\Admin\Resources\OrientationProgrammes\Actions;

use App\Actions\Programmes\ProgrammeLifecycle;
use App\Enums\ProgrammeStatus;
use App\Models\OrientationProgramme;
use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ProgrammeLifecycleActions
{
    public static function open(): Action
    {
        return Action::make('open')
            ->label(__('admin.actions.programmes.open.label'))
            ->icon('heroicon-o-play')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.programmes.open.heading'))
            ->modalSubmitActionLabel(__('admin.actions.programmes.open.confirm'))
            ->authorize('open')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Draft))
            ->successNotificationTitle(__('admin.actions.programmes.open.success'))
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->open($record, $actor));
            });
    }

    public static function close(): Action
    {
        return Action::make('close')
            ->label(__('admin.actions.programmes.close.label'))
            ->icon('heroicon-o-stop')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.programmes.close.heading'))
            ->modalSubmitActionLabel(__('admin.actions.programmes.close.confirm'))
            ->authorize('close')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Open))
            ->successNotificationTitle(__('admin.actions.programmes.close.success'))
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->close($record, $actor));
            });
    }

    public static function revertToDraft(): Action
    {
        return Action::make('revertToDraft')
            ->label(__('admin.actions.programmes.revert.label'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.programmes.revert.heading'))
            ->modalDescription(__('admin.actions.programmes.revert.description'))
            ->modalSubmitActionLabel(__('admin.actions.programmes.revert.confirm'))
            ->authorize('revertToDraft')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Open))
            ->successNotificationTitle(__('admin.actions.programmes.revert.success'))
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->revertToDraft($record, $actor));
            });
    }

    public static function archive(): Action
    {
        return Action::make('archive')
            ->label(__('admin.actions.programmes.archive.label'))
            ->icon('heroicon-o-archive-box')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.programmes.archive.heading'))
            ->modalSubmitActionLabel(__('admin.actions.programmes.archive.confirm'))
            ->authorize('archive')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Closed))
            ->successNotificationTitle(__('admin.actions.programmes.archive.success'))
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->archive($record, $actor));
            });
    }

    /**
     * @param  callable(User): OrientationProgramme  $transition
     */
    private static function run(Action $action, OrientationProgramme $record, callable $transition): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            $action->failure();

            return;
        }

        try {
            $transition($actor);
            $record->refresh();
            $action->success();
        } catch (DomainException $exception) {
            Notification::make()
                ->danger()
                ->title(__('admin.actions.programmes.failure'))
                ->body($exception->getMessage())
                ->send();

            $action->failure();
        }
    }

    private static function hasStatus(OrientationProgramme $programme, ProgrammeStatus $status): bool
    {
        return $programme->getAttribute('status') === $status;
    }
}
