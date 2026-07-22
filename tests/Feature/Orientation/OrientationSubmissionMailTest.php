<?php

use App\Actions\Orientation\ReopenOrientationSession;
use App\Actions\Orientation\SubmitOrientationSession;
use App\Enums\UserRoleName;
use App\Mail\OrientationSessionSubmittedMail;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

function submitSessionForMailTest(User $representative): void
{
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();

    app(SubmitOrientationSession::class)->handle($representative, [
        'representative_name' => 'Session Presenter',
        'topics' => 'Welcome and policies',
        'session_duration_id' => $duration->id,
        'custom_duration' => null,
        'delivery_method_id' => $method->id,
    ]);
}

test('a successful submission queues one email for each active programme administrator', function () {
    Mail::fake();
    OrientationProgramme::factory()->open()->create([
        'title_en' => 'Autumn Orientation',
    ]);
    $department = Department::factory()->create([
        'title_en' => 'People Department',
    ]);
    $representative = User::factory()->create([
        'name' => 'Department Submitter',
        'department_id' => $department->id,
    ]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    $activeAdministrators = User::factory()->count(2)->create();
    $activeAdministrators->each->assignRole(UserRoleName::ProgrammeAdmin->value);

    $inactiveAdministrator = User::factory()->inactive()->create();
    $inactiveAdministrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $deletedAdministrator = User::factory()->create();
    $deletedAdministrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $deletedAdministrator->delete();
    $superAdministrator = User::factory()->create();
    $superAdministrator->assignRole(UserRoleName::SuperAdmin->value);

    submitSessionForMailTest($representative);

    Mail::assertQueued(OrientationSessionSubmittedMail::class, 2);
    $activeAdministrators->each(function (User $administrator): void {
        Mail::assertQueued(
            OrientationSessionSubmittedMail::class,
            fn (OrientationSessionSubmittedMail $mail): bool => $mail->hasTo($administrator->email),
        );
    });
    Mail::assertNotQueued(
        OrientationSessionSubmittedMail::class,
        fn (OrientationSessionSubmittedMail $mail): bool => $mail->hasTo($inactiveAdministrator->email)
            || $mail->hasTo($deletedAdministrator->email)
            || $mail->hasTo($superAdministrator->email)
            || $mail->hasTo($representative->email),
    );

    $session = OrientationSession::query()->sole();
    Mail::assertQueued(OrientationSessionSubmittedMail::class, function (OrientationSessionSubmittedMail $mail) use ($session): bool {
        return $mail->programmeTitle === 'Autumn Orientation'
            && $mail->departmentTitle === 'People Department'
            && $mail->presenterName === 'Session Presenter'
            && $mail->submitterName === 'Department Submitter'
            && str_contains($mail->sessionUrl, "/admin/orientation-sessions/{$session->id}");
    });
});

test('submission email uses post-commit queueing with bounded retries', function () {
    $mail = new OrientationSessionSubmittedMail('', '', '', '', '', '', '', 'en');

    expect($mail)
        ->toBeInstanceOf(ShouldQueueAfterCommit::class)
        ->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and($mail->tries)->toBe(3)
        ->and($mail->backoff)->toBe(10);
});

test('a repeated rejected submission does not queue another email', function () {
    Mail::fake();
    $programme = OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $representative->department_id,
    ]);

    $this->actingAs($representative)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'representative_name' => 'Presenter',
            'topics' => 'Welcome',
            'session_duration_id' => $session->session_duration_id,
            'delivery_method_id' => $session->delivery_method_id,
        ])
        ->assertSessionHasErrors('form');

    Mail::assertNothingQueued();
});

test('submission succeeds when there are no programme administrators', function () {
    Mail::fake();
    OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    submitSessionForMailTest($representative);

    expect(OrientationSession::query()->sole()->submitted_at)->not->toBeNull();
    Mail::assertNothingQueued();
});

test('submission email links use the configured application url instead of the request host', function () {
    Mail::fake();
    config(['app.url' => 'https://orientation.example.test']);
    OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();

    $this->actingAs($representative)
        ->withHeader('Host', 'attacker.example.test')
        ->post('/orientation/submit', [
            'representative_name' => 'Session Presenter',
            'topics' => 'Welcome and policies',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertSessionHasNoErrors();

    $session = OrientationSession::query()->sole();
    Mail::assertQueued(
        OrientationSessionSubmittedMail::class,
        fn (OrientationSessionSubmittedMail $mail): bool => $mail->sessionUrl === "https://orientation.example.test/admin/orientation-sessions/{$session->id}",
    );
});

test('a reopened session queues a new email when it is submitted again', function () {
    Mail::fake();
    OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    submitSessionForMailTest($representative);
    $session = OrientationSession::query()->sole();
    Mail::assertQueued(OrientationSessionSubmittedMail::class, 1);

    app(ReopenOrientationSession::class)->handle($session, $administrator);
    Mail::fake();
    submitSessionForMailTest($representative);

    Mail::assertQueued(OrientationSessionSubmittedMail::class, 1);
});

test('submission email renders localized safe English and Arabic content', function () {
    $mail = new OrientationSessionSubmittedMail(
        recipientName: 'Programme Administrator',
        programmeTitle: 'Orientation Programme',
        departmentTitle: 'People Department',
        presenterName: '<script>alert(unsafe)</script>',
        submitterName: 'Department Submitter',
        submittedAt: 'Jul 21, 2026 10:00',
        sessionUrl: 'http://localhost/admin/orientation-sessions/1',
        localeCode: 'en',
    );

    app()->setLocale('en');
    $english = $mail->render();
    $englishText = view('mail-text.orientation.session-submitted', $mail->buildViewData())->render();

    expect($mail->envelope()->subject)->toBe('Orientation session submitted')
        ->and($english)->toContain('dir="ltr"')
        ->toContain('/images/moca-logo.png')
        ->toContain('People Department')
        ->toContain('&lt;script&gt;alert(unsafe)&lt;/script&gt;')
        ->not->toContain('<script>alert(unsafe)</script>')
        ->and($englishText)->toContain('People Department')
        ->toContain('http://localhost/admin/orientation-sessions/1')
        ->not->toMatch('/<[^>]+>/');

    app()->setLocale('ar');
    $arabicMail = new OrientationSessionSubmittedMail(
        recipientName: 'مدير البرنامج',
        programmeTitle: 'برنامج التعريف',
        departmentTitle: 'إدارة الموارد البشرية',
        presenterName: 'مقدم الجلسة',
        submitterName: 'ممثل الإدارة',
        submittedAt: '21 يوليو 2026 10:00',
        sessionUrl: 'http://localhost/admin/orientation-sessions/1',
        localeCode: 'ar',
    );
    $arabic = $arabicMail->render();
    $arabicText = view('mail-text.orientation.session-submitted', $arabicMail->buildViewData())->render();

    expect($arabicMail->envelope()->subject)->toBe('تم تقديم جلسة تعريف')
        ->and($arabic)->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="ar" dir="rtl">')
        ->toMatch('/<bdi dir="auto"[^>]*>مدير البرنامج<\/bdi>/')
        ->toMatch('/<bdi dir="auto"[^>]*>إدارة الموارد البشرية<\/bdi>/')
        ->toMatch('/<bdi dir="ltr"[^>]*>21 يوليو 2026 10:00<\/bdi>/')
        ->toContain('text-align: right;')
        ->toContain('جميع الحقوق محفوظة')
        ->toContain('إدارة الموارد البشرية')
        ->toContain('عرض الجلسة')
        ->and($arabicText)->toContain('إدارة الموارد البشرية')
        ->toContain('عرض الجلسة')
        ->toContain('http://localhost/admin/orientation-sessions/1')
        ->not->toMatch('/<[^>]+>/');

    $mail->assertSeeInText($mail->sessionUrl)->assertDontSeeInText('<');
    $arabicMail->assertSeeInText($arabicMail->sessionUrl)->assertDontSeeInText('<');
});
