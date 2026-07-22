<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrientationSessionSubmittedMail extends Mailable implements ShouldBeEncrypted, ShouldQueueAfterCommit
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $programmeTitle,
        public readonly string $departmentTitle,
        public readonly string $presenterName,
        public readonly string $submitterName,
        public readonly string $submittedAt,
        public readonly string $sessionUrl,
        public readonly string $localeCode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.submission.subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orientation.session-submitted',
            text: 'mail-text.orientation.session-submitted',
        );
    }
}
