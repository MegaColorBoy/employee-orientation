<?php

use App\Actions\Users\SendUserInvitation;
use App\Enums\UserRoleName;
use App\Mail\InvitationQueuedForAdminMail;
use App\Mail\UserInvitationMail;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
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
    config(['app.url' => 'https://orientation.example.test']);

    $user = app(SendUserInvitation::class)->invite($this->representative, $this->administrator);

    expect($user->invited_at)->not->toBeNull()
        ->and($user->invitation_sent_at)->not->toBeNull()
        ->and($user->invitation_accepted_at)->toBeNull()
        ->and($user->updated_by)->toBe($this->administrator->id);

    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use ($user): bool {
        return $mail->hasTo($user->email)
            && str_starts_with($mail->setupUrl, 'https://orientation.example.test/invitation/')
            && $mail->loginUrl === 'https://orientation.example.test/login'
            && str_contains($mail->setupUrl, urlencode($user->email))
            && $mail->departmentLabel === $user->department?->localizedTitle();
    });
    Mail::assertQueued(InvitationQueuedForAdminMail::class, function (InvitationQueuedForAdminMail $mail): bool {
        return $mail->hasTo($this->administrator->email)
            && $mail->recipientEmail === $this->representative->email
            && ! $mail->isResend;
    });

    $mail = new UserInvitationMail('', '', null, null, null, '', '', 60, '', '', 'en');

    expect($mail)
        ->toBeInstanceOf(ShouldQueueAfterCommit::class)
        ->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and($mail->tries)->toBe(3)
        ->and($mail->backoff)->toBe(10);

    expect(new InvitationQueuedForAdminMail('', '', '', '', false, '', 'en'))
        ->toBeInstanceOf(ShouldQueueAfterCommit::class)
        ->toBeInstanceOf(ShouldBeEncrypted::class);
});

test('resending preserves the first invitation time and invalidates the previous token', function () {
    Mail::fake();
    $service = app(SendUserInvitation::class);
    $firstMail = null;
    $secondMail = null;

    $first = $service->invite($this->representative, $this->administrator);
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$firstMail): bool {
        $firstMail = $mail;

        return true;
    });
    $firstToken = basename(parse_url($firstMail->setupUrl, PHP_URL_PATH));

    $this->travel(2)->minutes();
    Mail::fake();
    $second = $service->resend($this->representative->refresh(), $this->administrator);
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

    expect(fn () => app(SendUserInvitation::class)->invite($inactive, $this->administrator))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(SendUserInvitation::class)->invite($otherAdministrator, $this->administrator))
        ->toThrow(AuthorizationException::class);
});

test('invitation audit data never contains the setup token', function () {
    Mail::fake();
    $mail = null;

    app(SendUserInvitation::class)->invite($this->representative, $this->administrator);
    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $queuedMail) use (&$mail): bool {
        $mail = $queuedMail;

        return true;
    });
    $token = basename(parse_url($mail->setupUrl, PHP_URL_PATH));
    $activity = Activity::query()->where('event', 'user_invitation_queued')->firstOrFail();

    expect($activity->properties->toJson())->not->toContain($token);
});

test('invitation emails render localized Arabic content with rtl direction', function () {
    Mail::fake();
    config(['app.locale' => 'ar']);
    app()->setLocale('ar');
    $this->representative->department->update([
        'title_ar' => 'إدارة الموارد البشرية',
    ]);
    $userMail = null;
    $administratorMail = null;

    app(SendUserInvitation::class)->invite($this->representative, $this->administrator);

    Mail::assertQueued(UserInvitationMail::class, function (UserInvitationMail $mail) use (&$userMail): bool {
        $userMail = $mail;

        return $mail->localeCode === 'ar'
            && $mail->departmentLabel === 'إدارة الموارد البشرية'
            && $mail->roleLabel === UserRoleName::DepartmentRepresentative->label('ar');
    });
    Mail::assertQueued(InvitationQueuedForAdminMail::class, function (InvitationQueuedForAdminMail $mail) use (&$administratorMail): bool {
        $administratorMail = $mail;

        return $mail->localeCode === 'ar';
    });

    $userMailText = view('mail-text.users.invitation', $userMail->buildViewData())->render();
    $administratorMailText = view('mail-text.users.invitation-queued-admin', $administratorMail->buildViewData())->render();

    expect($userMail->envelope()->subject)->toBe('دعوتك إلى برنامج التعريف')
        ->and($userMail->render())->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="ar" dir="rtl">')
        ->toMatch('/<bdi dir="auto"[^>]*>إدارة الموارد البشرية<\/bdi>/')
        ->toMatch('/<bdi dir="ltr"[^>]*><a href=/')
        ->toContain('text-align: right;')
        ->toContain('جميع الحقوق محفوظة')
        ->toContain('تعيين كلمة المرور')
        ->and($userMailText)->toContain('تعيين كلمة المرور')
        ->toContain($userMail->setupUrl)
        ->not->toMatch('/<[^>]+>/')
        ->and($administratorMail->envelope()->subject)->toBe('تمت إضافة دعوة المستخدم إلى قائمة الانتظار')
        ->and($administratorMail->render())->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="ar" dir="rtl">')
        ->toMatch('/<bdi dir="ltr"[^>]*>'.preg_quote($this->representative->email, '/').'<\/bdi>/')
        ->toContain('لا تتضمن رسالة التأكيد هذه رابط إعداد كلمة مرور المستخدم')
        ->and($administratorMailText)->toContain('لا تتضمن رسالة التأكيد هذه رابط إعداد كلمة مرور المستخدم')
        ->not->toMatch('/<[^>]+>/');

    $userMail->assertSeeInText($userMail->setupUrl)->assertDontSeeInText('<');
    $administratorMail->assertSeeInText('لا تتضمن رسالة التأكيد هذه رابط إعداد كلمة مرور المستخدم')->assertDontSeeInText('<');
});

test('recipient locale falls back to app locale and administrator confirmation captures the active locale', function () {
    Mail::fake();
    config(['app.locale' => 'en']);

    app(SendUserInvitation::class)->invite($this->representative, $this->administrator);

    Mail::assertQueued(UserInvitationMail::class, fn (UserInvitationMail $mail): bool => $mail->localeCode === 'en');

    Mail::fake();
    app()->setLocale('ar');
    $otherRepresentative = User::factory()->withDepartment()->create();
    $otherRepresentative->assignRole(UserRoleName::DepartmentRepresentative->value);
    app(SendUserInvitation::class)->invite($otherRepresentative, $this->administrator);

    Mail::assertQueued(InvitationQueuedForAdminMail::class, fn (InvitationQueuedForAdminMail $mail): bool => $mail->localeCode === 'ar');
});

test('a stale initial invitation action is idempotent but an explicit resend replaces the token', function () {
    Mail::fake();
    $service = app(SendUserInvitation::class);
    $service->invite($this->representative, $this->administrator);
    $firstSentAt = $this->representative->refresh()->invitation_sent_at;

    Mail::fake();
    $service->invite($this->representative, $this->administrator);

    Mail::assertNothingQueued();
    expect($this->representative->refresh()->invitation_sent_at?->equalTo($firstSentAt))->toBeTrue();

    $this->travel(1)->minute();
    $service->resend($this->representative, $this->administrator);

    Mail::assertQueued(UserInvitationMail::class, 1);
    Mail::assertQueued(InvitationQueuedForAdminMail::class, 1);
    expect($this->representative->refresh()->invitation_sent_at?->greaterThan($firstSentAt))->toBeTrue();
});

test('the mailable locale controls the outer wrapper independently of locale data', function () {
    app()->setLocale('ar');

    $mail = (new UserInvitationMail(
        recipientName: 'English Recipient',
        roleLabel: 'Representative',
        departmentLabel: null,
        programmeTitle: null,
        submissionDeadline: null,
        setupUrl: 'https://orientation.example.test/invitation/token',
        loginUrl: 'https://orientation.example.test/login',
        expiresInMinutes: 60,
        supportName: 'Support Team',
        supportEmail: 'support@example.test',
        localeCode: 'ar',
    ))->locale('en');

    expect($mail->render())
        ->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="en" dir="ltr">')
        ->toContain('Welcome,')
        ->toContain('All rights reserved.')
        ->not->toContain('جميع الحقوق محفوظة');
});
