<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Users\ChangeUserAccess;
use App\Actions\Users\SendUserInvitation;
use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;

class UserManagementActions
{
    /**
     * @return array<Action>
     */
    public static function grouped(): array
    {
        return [
            self::sendInvitation(),
            self::resendInvitation(),
            self::activate(),
            self::deactivate(),
            self::enableLocalLogin(),
            self::disableLocalLogin(),
            self::resetOidcBinding(),
            self::delete(),
        ];
    }

    public static function sendInvitation(): Action
    {
        return Action::make('sendInvitation')
            ->label('Send invitation')
            ->icon('heroicon-o-envelope')
            ->color('primary')
            ->requiresConfirmation()
            ->authorize('sendInvitation')
            ->visible(fn (User $record): bool => $record->invited_at === null
                && $record->invitation_accepted_at === null
                && $record->is_active
                && $record->local_login_enabled)
            ->successNotificationTitle('Invitation queued')
            ->action(function (Action $action, User $record, SendUserInvitation $sendInvitation): void {
                self::run($action, $record, fn (User $actor) => $sendInvitation->handle($record, $actor));
            });
    }

    public static function resendInvitation(): Action
    {
        return Action::make('resendInvitation')
            ->label('Resend invitation')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->requiresConfirmation()
            ->authorize('sendInvitation')
            ->visible(fn (User $record): bool => $record->hasPendingInvitation()
                && $record->invitation_sent_at !== null
                && $record->is_active
                && $record->local_login_enabled)
            ->successNotificationTitle('Invitation requeued')
            ->action(function (Action $action, User $record, SendUserInvitation $sendInvitation): void {
                self::run($action, $record, fn (User $actor) => $sendInvitation->handle($record, $actor));
            });
    }

    public static function activate(): Action
    {
        return Action::make('activate')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->authorize('activate')
            ->visible(fn (User $record): bool => ! $record->is_active)
            ->successNotificationTitle('User activated')
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->activate($record, $actor));
            });
    }

    public static function deactivate(): Action
    {
        return Action::make('deactivate')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize('deactivate')
            ->visible(fn (User $record): bool => $record->is_active)
            ->successNotificationTitle('User deactivated')
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->deactivate($record, $actor));
            });
    }

    public static function enableLocalLogin(): Action
    {
        return Action::make('enableLocalLogin')
            ->label('Enable local login')
            ->icon('heroicon-o-lock-open')
            ->requiresConfirmation()
            ->authorize('enableLocalLogin')
            ->visible(fn (User $record): bool => ! $record->local_login_enabled)
            ->successNotificationTitle('Local login enabled')
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->enableLocalLogin($record, $actor));
            });
    }

    public static function disableLocalLogin(): Action
    {
        return Action::make('disableLocalLogin')
            ->label('Disable local login')
            ->icon('heroicon-o-lock-closed')
            ->color('warning')
            ->requiresConfirmation()
            ->authorize('disableLocalLogin')
            ->visible(fn (User $record): bool => $record->local_login_enabled)
            ->successNotificationTitle('Local login disabled')
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->disableLocalLogin($record, $actor));
            });
    }

    public static function resetOidcBinding(): Action
    {
        return Action::make('resetOidcBinding')
            ->label('Reset OIDC binding')
            ->icon('heroicon-o-arrow-path-rounded-square')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize('resetOidcBinding')
            ->visible(fn (User $record): bool => $record->oidc_issuer !== null || $record->oidc_subject !== null)
            ->successNotificationTitle('OIDC binding reset')
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->resetOidcBinding($record, $actor));
            });
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->after(function (User $record): void {
                $actor = auth()->user();

                if ($actor instanceof User) {
                    activity('users')
                        ->causedBy($actor)
                        ->performedOn($record)
                        ->event('user_deleted')
                        ->log('User deleted');
                }
            });
    }

    /**
     * @param  callable(User): User  $operation
     */
    private static function run(Action $action, User $record, callable $operation): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            $action->failure();

            return;
        }

        try {
            $operation($actor);
            $record->refresh();
            $action->success();
        } catch (DomainException $exception) {
            Notification::make()
                ->danger()
                ->title('User action failed')
                ->body($exception->getMessage())
                ->send();

            $action->failure();
        }
    }
}
