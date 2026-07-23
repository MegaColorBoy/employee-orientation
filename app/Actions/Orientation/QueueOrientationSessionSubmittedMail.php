<?php

namespace App\Actions\Orientation;

use App\Actions\OperationalRecipients\ResolveOperationalRecipients;
use App\Mail\OrientationSessionSubmittedMail;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use App\Support\TrustedUrl;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class QueueOrientationSessionSubmittedMail
{
    public function __construct(
        private TrustedUrl $url,
        private ResolveOperationalRecipients $recipients,
    ) {}

    public function handle(
        OrientationSession $session,
        User $submitter,
        OrientationProgramme $programme,
        Department $department,
    ): void {
        $locale = (string) config('app.locale', 'en');
        $submittedAt = Carbon::parse($session->getAttribute('submitted_at'))
            ->locale($locale)
            ->translatedFormat('M j, Y H:i');
        $sessionUrl = $this->url->route('filament.admin.resources.orientation-sessions.view', [
            'record' => $session->getKey(),
        ]);

        $recipients = $this->recipients->handle();

        $recipients->each(function ($recipient) use ($session, $submitter, $programme, $department, $locale, $submittedAt, $sessionUrl): void {
            Mail::to((string) $recipient->getAttribute('email'))->queue(
                (new OrientationSessionSubmittedMail(
                    recipientName: __('mail.common.administrator', locale: $locale),
                    programmeTitle: $programme->localizedTitle($locale),
                    departmentTitle: $department->localizedTitle($locale),
                    presenterName: $session->presenterNames($locale),
                    submitterName: $submitter->name,
                    submittedAt: $submittedAt,
                    sessionUrl: $sessionUrl,
                    localeCode: $locale,
                ))->locale($locale),
            );
        });

        activity('operational_mail')
            ->causedBy($submitter)
            ->performedOn($session)
            ->event('orientation_submission_mail_queued')
            ->withProperties([
                'recipient_ids' => $recipients->modelKeys(),
                'recipient_count' => $recipients->count(),
            ])
            ->log('Orientation submission mail queued');
    }
}
