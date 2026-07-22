<?php

use App\Mail\OrientationSessionSubmittedMail;
use App\Mail\UserInvitationMail;
use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(DatabaseMigrations::class);

function exhaustQueuedMailJob(): void
{
    foreach (range(1, 3) as $attempt) {
        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--sleep' => 0,
            '--backoff' => 0,
        ]);
        DB::table('jobs')->update(['available_at' => 0]);
    }
}

beforeEach(function () {
    config([
        'app.url' => 'https://orientation.example.test',
        'queue.default' => 'database',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
        'mail.mailers.smtp.timeout' => 1,
    ]);
    app('mail.manager')->purge();
});

test('reset notification database payload is encrypted and waits for commit', function () {
    $user = User::factory()->create();
    $token = 'known-sensitive-reset-token';

    DB::beginTransaction();
    $user->notify(new ResetPassword($token, 'en'));
    expect(DB::table('jobs')->count())->toBe(0);
    DB::commit();

    $payload = DB::table('jobs')->value('payload');

    expect($payload)
        ->toBeString()
        ->not->toContain($token)
        ->not->toContain("https://orientation.example.test/reset-password/{$token}")
        ->and(json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'])
        ->toBeString()
        ->not->toContain(ResetPassword::class);
});

test('submission mail database payload encrypts its secured record URL', function () {
    $sessionUrl = 'https://orientation.example.test/admin/orientation-sessions/987';

    Mail::to('administrator@example.test')->queue(new OrientationSessionSubmittedMail(
        recipientName: 'Administrator',
        programmeTitle: 'Programme',
        departmentTitle: 'Department',
        presenterName: 'Presenter',
        submitterName: 'Submitter',
        submittedAt: 'Jul 22, 2026 10:00',
        sessionUrl: $sessionUrl,
        localeCode: 'en',
    ));

    $payload = DB::table('jobs')->value('payload');

    expect($payload)
        ->toBeString()
        ->not->toContain($sessionUrl)
        ->and(json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'])
        ->toBeString()
        ->not->toContain(OrientationSessionSubmittedMail::class);
});

test('an exhausted mail job can be retried after transport recovery', function () {
    $user = User::factory()->create();
    $user->notify(new ResetPassword('retry-sensitive-token', 'en'));

    exhaustQueuedMailJob();

    $failed = DB::table('failed_jobs')->sole();
    expect(DB::table('jobs')->count())->toBe(0)
        ->and($failed->payload)->not->toContain('retry-sensitive-token');

    config(['mail.default' => 'array']);
    app('mail.manager')->purge();
    expect(Artisan::call('queue:retry', ['id' => [$failed->uuid]]))->toBe(0);
    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1);

    DB::table('jobs')->update(['available_at' => 0]);
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true]);

    $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and($messages)->toHaveCount(1)
        ->and($messages->first()->getOriginalMessage()->getTextBody())
        ->toContain('https://orientation.example.test/reset-password/retry-sensitive-token')
        ->not->toMatch('/<[^>]+>/');
});

test('an exhausted invitation mail failed payload does not expose its setup URL or token', function () {
    $token = 'failed-sensitive-invitation-token';
    $setupUrl = "https://orientation.example.test/invitation/{$token}?email=user%40example.test";
    Mail::to('user@example.test')->queue(new UserInvitationMail(
        recipientName: 'User',
        roleLabel: 'Representative',
        departmentLabel: null,
        programmeTitle: null,
        submissionDeadline: null,
        setupUrl: $setupUrl,
        loginUrl: 'https://orientation.example.test/login',
        expiresInMinutes: 60,
        supportName: 'Administrator',
        supportEmail: 'administrator@example.test',
        localeCode: 'en',
    ));

    exhaustQueuedMailJob();

    $failed = DB::table('failed_jobs')->sole();
    expect($failed->payload)
        ->not->toContain($token)
        ->not->toContain($setupUrl);
});

test('an exhausted mail job can be deliberately forgotten', function () {
    User::factory()->create()->notify(new ResetPassword('forget-sensitive-token', 'en'));
    exhaustQueuedMailJob();
    $uuid = DB::table('failed_jobs')->value('uuid');

    expect($uuid)->toBeString()
        ->and(Artisan::call('queue:forget', ['id' => $uuid]))->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0);
});
