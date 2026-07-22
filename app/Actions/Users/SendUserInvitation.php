<?php

namespace App\Actions\Users;

use App\Enums\ProgrammeStatus;
use App\Enums\UserRoleName;
use App\Mail\InvitationQueuedForAdminMail;
use App\Mail\UserInvitationMail;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\User;
use App\Support\LocalAuthentication;
use App\Support\TrustedUrl;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendUserInvitation
{
    public function __construct(
        private readonly LocalAuthentication $localAuthentication,
        private readonly TrustedUrl $url,
    ) {}

    public function handle(User $target, User $actor): User
    {
        Gate::forUser($actor)->authorize('sendInvitation', $target);

        return DB::transaction(function () use ($target, $actor): User {
            $user = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('sendInvitation', $user);

            if (! $this->localAuthentication->userIsEligible($user)) {
                throw new DomainException('Only active users with local login enabled can be invited.');
            }

            if ($user->invitation_accepted_at !== null) {
                throw new DomainException('This user has already accepted an invitation.');
            }

            $roleName = $user->getRoleNames()->first();
            $role = is_string($roleName) ? UserRoleName::tryFrom($roleName) : null;

            if (! $role) {
                throw new DomainException('The user must have an application role before invitation.');
            }

            if ($role === UserRoleName::DepartmentRepresentative && $user->department_id === null) {
                throw new DomainException('A department representative must have a department before invitation.');
            }

            $isResend = $user->invitation_sent_at !== null;
            $queuedAt = now();
            $locale = (string) config('app.locale', 'en');
            $token = Password::broker(config('fortify.passwords'))->createToken($user);
            $setupUrl = $this->url->route('invitation.password.create', [
                'token' => $token,
                'email' => $user->email,
            ]);
            $programme = OrientationProgramme::query()
                ->where('status', ProgrammeStatus::Open->value)
                ->first();
            $department = $user->department;

            $user->forceFill([
                'invited_at' => $user->invited_at ?? $queuedAt,
                'invitation_sent_at' => $queuedAt,
                'updated_by' => $actor->getKey(),
            ])->save();

            activity('users')
                ->causedBy($actor)
                ->performedOn($user)
                ->event($isResend ? 'user_invitation_requeued' : 'user_invitation_queued')
                ->withProperty('is_resend', $isResend)
                ->log($isResend ? 'User invitation requeued' : 'User invitation queued');

            Mail::to($user->email, $user->name)->queue(
                (new UserInvitationMail(
                    recipientName: $user->name,
                    roleLabel: $role->label($locale),
                    departmentLabel: $department instanceof Department ? $department->localizedTitle($locale) : null,
                    programmeTitle: $programme?->localizedTitle($locale),
                    submissionDeadline: $this->formatDeadline($programme, $locale),
                    setupUrl: $setupUrl,
                    loginUrl: $this->url->route('login'),
                    expiresInMinutes: (int) config('auth.passwords.'.config('fortify.passwords').'.expire', 60),
                    supportName: $actor->name,
                    supportEmail: $actor->email,
                    localeCode: $locale,
                ))->locale($locale),
            );

            Mail::to($actor->email, $actor->name)->queue(
                (new InvitationQueuedForAdminMail(
                    administratorName: $actor->name,
                    recipientName: $user->name,
                    recipientEmail: $user->email,
                    roleLabel: $role->label($locale),
                    isResend: $isResend,
                    queuedAt: $queuedAt->locale($locale)->translatedFormat('M j, Y H:i'),
                    localeCode: $locale,
                ))->locale($locale),
            );

            return $user->refresh();
        }, 3);
    }

    private function formatDeadline(?OrientationProgramme $programme, string $locale): ?string
    {
        $deadline = $programme?->getAttribute('submission_closes_at');

        return $deadline instanceof Carbon
            ? $deadline->locale($locale)->translatedFormat('M j, Y H:i')
            : null;
    }
}
