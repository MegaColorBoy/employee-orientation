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
            ->label('Open programme')
            ->icon('heroicon-o-play')
            ->color('success')
            ->requiresConfirmation()
            ->authorize('open')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Draft))
            ->successNotificationTitle('Programme opened')
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->open($record, $actor));
            });
    }

    public static function close(): Action
    {
        return Action::make('close')
            ->label('Close programme')
            ->icon('heroicon-o-stop')
            ->color('warning')
            ->requiresConfirmation()
            ->authorize('close')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Open))
            ->successNotificationTitle('Programme closed')
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->close($record, $actor));
            });
    }

    public static function revertToDraft(): Action
    {
        return Action::make('revertToDraft')
            ->label('Revert to draft')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('This is allowed only when no orientation sessions exist for the programme.')
            ->authorize('revertToDraft')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Open))
            ->successNotificationTitle('Programme reverted to draft')
            ->action(function (Action $action, OrientationProgramme $record, ProgrammeLifecycle $lifecycle): void {
                self::run($action, $record, fn (User $actor) => $lifecycle->revertToDraft($record, $actor));
            });
    }

    public static function archive(): Action
    {
        return Action::make('archive')
            ->label('Archive programme')
            ->icon('heroicon-o-archive-box')
            ->color('gray')
            ->requiresConfirmation()
            ->authorize('archive')
            ->visible(fn (OrientationProgramme $record): bool => self::hasStatus($record, ProgrammeStatus::Closed))
            ->successNotificationTitle('Programme archived')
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
                ->title('Programme transition failed')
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
