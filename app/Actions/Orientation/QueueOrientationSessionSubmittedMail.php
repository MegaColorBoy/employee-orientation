<?php

namespace App\Actions\Orientation;

use App\Enums\UserRoleName;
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
    public function __construct(private TrustedUrl $url) {}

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

        User::role(UserRoleName::ProgrammeAdmin->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'email'])
            ->each(function (User $recipient) use ($session, $submitter, $programme, $department, $locale, $submittedAt, $sessionUrl): void {
                Mail::to($recipient->email, $recipient->name)->queue(
                    (new OrientationSessionSubmittedMail(
                        recipientName: $recipient->name,
                        programmeTitle: $programme->localizedTitle($locale),
                        departmentTitle: $department->localizedTitle($locale),
                        presenterName: (string) $session->getAttribute('representative_name'),
                        submitterName: $submitter->name,
                        submittedAt: $submittedAt,
                        sessionUrl: $sessionUrl,
                        localeCode: $locale,
                    ))->locale($locale),
                );
            });
    }
}
