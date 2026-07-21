<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationQueuedForAdminMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $administratorName,
        public readonly string $recipientName,
        public readonly string $recipientEmail,
        public readonly string $roleLabel,
        public readonly bool $isResend,
        public readonly string $queuedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'User invitation queued');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.users.invitation-queued-admin');
    }
}
