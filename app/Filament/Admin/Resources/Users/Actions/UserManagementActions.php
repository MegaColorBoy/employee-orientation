<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Users\ChangeUserAccess;
use App\Actions\Users\DeleteUser;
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
            ->label(__('admin.actions.users.send_invitation.label'))
            ->icon('heroicon-o-envelope')
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.send_invitation.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.send_invitation.confirm'))
            ->authorize('sendInvitation')
            ->visible(fn (User $record): bool => $record->invited_at === null
                && $record->invitation_accepted_at === null
                && $record->is_active
                && $record->local_login_enabled)
            ->successNotificationTitle(__('admin.actions.users.send_invitation.success'))
            ->action(function (Action $action, User $record, SendUserInvitation $sendInvitation): void {
                self::run($action, $record, fn (User $actor) => $sendInvitation->invite($record, $actor));
            });
    }

    public static function resendInvitation(): Action
    {
        return Action::make('resendInvitation')
            ->label(__('admin.actions.users.resend_invitation.label'))
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.resend_invitation.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.resend_invitation.confirm'))
            ->authorize('sendInvitation')
            ->visible(fn (User $record): bool => $record->hasPendingInvitation()
                && $record->invitation_sent_at !== null
                && $record->is_active
                && $record->local_login_enabled)
            ->successNotificationTitle(__('admin.actions.users.resend_invitation.success'))
            ->action(function (Action $action, User $record, SendUserInvitation $sendInvitation): void {
                self::run($action, $record, fn (User $actor) => $sendInvitation->resend($record, $actor));
            });
    }

    public static function activate(): Action
    {
        return Action::make('activate')
            ->label(__('admin.actions.users.activate.label'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.activate.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.activate.confirm'))
            ->authorize('activate')
            ->visible(fn (User $record): bool => ! $record->is_active)
            ->successNotificationTitle(__('admin.actions.users.activate.success'))
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->activate($record, $actor));
            });
    }

    public static function deactivate(): Action
    {
        return Action::make('deactivate')
            ->label(__('admin.actions.users.deactivate.label'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.deactivate.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.deactivate.confirm'))
            ->authorize('deactivate')
            ->visible(fn (User $record): bool => $record->is_active)
            ->successNotificationTitle(__('admin.actions.users.deactivate.success'))
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->deactivate($record, $actor));
            });
    }

    public static function enableLocalLogin(): Action
    {
        return Action::make('enableLocalLogin')
            ->label(__('admin.actions.users.enable_local_login.label'))
            ->icon('heroicon-o-lock-open')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.enable_local_login.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.enable_local_login.confirm'))
            ->authorize('enableLocalLogin')
            ->visible(fn (User $record): bool => ! $record->local_login_enabled)
            ->successNotificationTitle(__('admin.actions.users.enable_local_login.success'))
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->enableLocalLogin($record, $actor));
            });
    }

    public static function disableLocalLogin(): Action
    {
        return Action::make('disableLocalLogin')
            ->label(__('admin.actions.users.disable_local_login.label'))
            ->icon('heroicon-o-lock-closed')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.disable_local_login.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.disable_local_login.confirm'))
            ->authorize('disableLocalLogin')
            ->visible(fn (User $record): bool => $record->local_login_enabled)
            ->successNotificationTitle(__('admin.actions.users.disable_local_login.success'))
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->disableLocalLogin($record, $actor));
            });
    }

    public static function resetOidcBinding(): Action
    {
        return Action::make('resetOidcBinding')
            ->label(__('admin.actions.users.reset_oidc.label'))
            ->icon('heroicon-o-arrow-path-rounded-square')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('admin.actions.users.reset_oidc.heading'))
            ->modalSubmitActionLabel(__('admin.actions.users.reset_oidc.confirm'))
            ->authorize('resetOidcBinding')
            ->visible(fn (User $record): bool => $record->oidc_issuer !== null || $record->oidc_subject !== null)
            ->successNotificationTitle(__('admin.actions.users.reset_oidc.success'))
            ->action(function (Action $action, User $record, ChangeUserAccess $access): void {
                self::run($action, $record, fn (User $actor) => $access->resetOidcBinding($record, $actor));
            });
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (User $record, DeleteUser $delete): bool {
                $actor = auth()->user();

                if (! $actor instanceof User) {
                    return false;
                }

                return $delete->handle($record, $actor);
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
                ->title(__('admin.actions.users.failure'))
                ->body($exception->getMessage())
                ->send();

            $action->failure();
        }
    }
}
