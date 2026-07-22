<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\TrustedUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPassword extends Notification implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        #[\SensitiveParameter]
        public readonly string $token,
        public readonly string $localeCode,
    ) {
        $this->locale($localeCode);
    }

    /** @return array<int, string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $resetUrl = app(TrustedUrl::class)->route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
        $expiresInMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject(__('mail.reset.subject'))
            ->action(__('mail.reset.actions.reset_password'), $resetUrl)
            ->view([
                'html' => fn (array $data) => app(Markdown::class)->render('mail.password.reset', $data),
                'text' => 'mail-text.password.reset',
            ], [
                'resetUrl' => $resetUrl,
                'expiresInMinutes' => $expiresInMinutes,
            ]);
    }
}
