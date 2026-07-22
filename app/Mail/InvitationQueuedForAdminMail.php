<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationQueuedForAdminMail extends Mailable implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $administratorName,
        public readonly string $recipientName,
        public readonly string $recipientEmail,
        public readonly string $roleLabel,
        public readonly bool $isResend,
        public readonly string $queuedAt,
        public readonly string $localeCode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.invitation_admin.subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.users.invitation-queued-admin',
            text: 'mail-text.users.invitation-queued-admin',
        );
    }
}
