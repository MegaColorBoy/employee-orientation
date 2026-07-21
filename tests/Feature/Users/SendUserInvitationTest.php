<?php

use App\Actions\Users\SendUserInvitation;
use App\Enums\UserRoleName;
use App\Mail\InvitationQueuedForAdminMail;
use App\Mail\UserInvitationMail;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->representative = User::factory()->withDepartment()->create();
    $this->representative->assignRole(UserRoleName::DepartmentRepresentative->value);
});

test('an invitation queues user and administrator emails after tracking the invitation', function () {
    Mail::fake();

    $user = app(SendUserInvitation::class)->handle($this->representative, $this->administrator);

    expect($user->invited_at)->not->toBeNull()
        ->and($user->invitation_sent_at)->not->toBeNull()
        ->and($user->invitation_accepted_at)->toBeNull()
        ->and($user->updated_by)->toBe($this->administrator->id);

    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use ($user): bool {
        return $mail->hasTo($user->email)
            && str_contains($mail->setupUrl, '/invitation/')
            && str_contains($mail->setupUrl, urlencode($user->email))
            && $mail->departmentLabel === $user->department?->localizedTitle();
    });
    Mail::assertQueued(InvitationQueuedForAdminMail::class, function (InvitationQueuedForAdminMail $mail): bool {
        return $mail->hasTo($this->administrator->email)
            && $mail->recipientEmail === $this->representative->email
            && ! $mail->isResend;
    });

    expect(new UserInvitationMail('', '', null, null, null, '', '', 60, '', ''))
        ->toBeInstanceOf(ShouldQueueAfterCommit::class);
});

test('resending preserves the first invitation time and invalidates the previous token', function () {
    Mail::fake();
    $service = app(SendUserInvitation::class);
    $firstMail = null;
    $secondMail = null;

    $first = $service->handle($this->representative, $this->administrator);
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$firstMail): bool {
        $firstMail = $mail;

        return true;
    });
    $firstToken = basename(parse_url($firstMail->setupUrl, PHP_URL_PATH));

    $this->travel(2)->minutes();
    Mail::fake();
    $second = $service->handle($this->representative->refresh(), $this->administrator);
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$secondMail): bool {
        $secondMail = $mail;

        return true;
    });
    $secondToken = basename(parse_url($secondMail->setupUrl, PHP_URL_PATH));

    expect($second->invited_at?->equalTo($first->invited_at))->toBeTrue()
        ->and($second->invitation_sent_at?->greaterThan($first->invitation_sent_at))->toBeTrue()
        ->and(Password::broker()->tokenExists($second, $firstToken))->toBeFalse()
        ->and(Password::broker()->tokenExists($second, $secondToken))->toBeTrue();

    Mail::assertQueued(InvitationQueuedForAdminMail::class, fn (InvitationQueuedForAdminMail $mail): bool => $mail->isResend);
});

test('ineligible and unauthorized users cannot be invited', function () {
    $inactive = User::factory()->inactive()->create();
    $inactive->assignRole(UserRoleName::DepartmentRepresentative->value);
    $otherAdministrator = User::factory()->create();
    $otherAdministrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    expect(fn () => app(SendUserInvitation::class)->handle($inactive, $this->administrator))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(SendUserInvitation::class)->handle($otherAdministrator, $this->administrator))
        ->toThrow(AuthorizationException::class);
});

test('invitation audit data never contains the setup token', function () {
    Mail::fake();
    $mail = null;

    app(SendUserInvitation::class)->handle($this->representative, $this->administrator);
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $queuedMail) use (&$mail): bool {
        $mail = $queuedMail;

        return true;
    });
    $token = basename(parse_url($mail->setupUrl, PHP_URL_PATH));
    $activity = Activity::query()->where('event', 'user_invitation_queued')->firstOrFail();

    expect($activity->properties->toJson())->not->toContain($token);
});
