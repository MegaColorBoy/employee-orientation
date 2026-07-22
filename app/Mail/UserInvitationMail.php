<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $roleLabel,
        public readonly ?string $departmentLabel,
        public readonly ?string $programmeTitle,
        public readonly ?string $submissionDeadline,
        public readonly string $setupUrl,
        public readonly string $loginUrl,
        public readonly int $expiresInMinutes,
        public readonly string $supportName,
        public readonly string $supportEmail,
        public readonly string $localeCode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.invitation.subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.users.invitation',
            text: 'mail-text.users.invitation',
        );
    }
}
