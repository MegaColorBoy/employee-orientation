<?php

namespace App\Actions\Users;

use App\Actions\OperationalRecipients\ResolveOperationalRecipients;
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
        private readonly ResolveOperationalRecipients $operationalRecipients,
    ) {}

    public function invite(User $target, User $actor): User
    {
        return $this->send($target, $actor, false);
    }

    public function resend(User $target, User $actor): User
    {
        return $this->send($target, $actor, true);
    }

    private function send(User $target, User $actor, bool $isResend): User
    {
        Gate::forUser($actor)->authorize('sendInvitation', $target);

        return DB::transaction(function () use ($target, $actor, $isResend): User {
            $user = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('sendInvitation', $user);

            if (! $this->localAuthentication->userIsEligible($user)) {
                throw new DomainException(__('admin.exceptions.users.invitation_ineligible'));
            }

            if ($user->invitation_accepted_at !== null) {
                throw new DomainException(__('admin.exceptions.users.invitation_accepted'));
            }

            if (! $isResend && $user->invitation_sent_at !== null) {
                return $user;
            }

            if ($isResend && $user->invitation_sent_at === null) {
                throw new DomainException(__('admin.exceptions.users.invitation_not_sent'));
            }

            $roleName = $user->getRoleNames()->first();
            $role = is_string($roleName) ? UserRoleName::tryFrom($roleName) : null;

            if (! $role) {
                throw new DomainException(__('admin.exceptions.users.invitation_role_required'));
            }

            if ($role === UserRoleName::DepartmentRepresentative && $user->department_id === null) {
                throw new DomainException(__('admin.exceptions.users.invitation_department_required'));
            }

            $queuedAt = now();
            $recipientLocale = (string) config('app.locale', 'en');
            $administratorLocale = (string) config('app.locale', 'en');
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
                    roleLabel: $role->label($recipientLocale),
                    departmentLabel: $department instanceof Department ? $department->localizedTitle($recipientLocale) : null,
                    programmeTitle: $programme?->localizedTitle($recipientLocale),
                    submissionDeadline: $this->formatDeadline($programme, $recipientLocale),
                    setupUrl: $setupUrl,
                    loginUrl: $this->url->route('login'),
                    expiresInMinutes: (int) config('auth.passwords.'.config('fortify.passwords').'.expire', 60),
                    supportName: $actor->name,
                    supportEmail: $actor->email,
                    localeCode: $recipientLocale,
                ))->locale($recipientLocale),
            );

            $operationalRecipients = $this->operationalRecipients->handle();

            $operationalRecipients->each(function ($recipient) use ($user, $role, $administratorLocale, $isResend, $queuedAt): void {
                Mail::to((string) $recipient->getAttribute('email'))->queue(new InvitationQueuedForAdminMail(
                    administratorName: __('mail.common.administrator', locale: $administratorLocale),
                    recipientName: $user->name,
                    recipientEmail: $user->email,
                    roleLabel: $role->label($administratorLocale),
                    isResend: $isResend,
                    queuedAt: $queuedAt->locale($administratorLocale)->translatedFormat('M j, Y H:i'),
                    localeCode: $administratorLocale,
                )->locale($administratorLocale));
            });

            activity('operational_mail')
                ->causedBy($actor)
                ->performedOn($user)
                ->event('invitation_confirmation_mail_queued')
                ->withProperties([
                    'recipient_ids' => $operationalRecipients->modelKeys(),
                    'recipient_count' => $operationalRecipients->count(),
                ])
                ->log('Invitation confirmation mail queued');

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
