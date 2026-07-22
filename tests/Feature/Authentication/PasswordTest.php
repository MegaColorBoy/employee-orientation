<?php

use App\Enums\UserRoleName;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('an eligible user can request a password reset link', function () {
    Notification::fake();
    config(['app.url' => 'https://orientation.example.test']);
    $user = User::factory()->create();

    $response = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $user->email,
    ]);

    $response->assertRedirect('/forgot-password')->assertSessionHas('status');
    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        fn (ResetPassword $notification): bool => str_starts_with(
            (string) $notification->toMail($user)->actionUrl,
            'https://orientation.example.test/reset-password/',
        ),
    );
});

test('password reset requests are rate limited', function () {
    Notification::fake();
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password');
    }

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertTooManyRequests();
});

test('password update attempts are rate limited', function () {
    $payload = [
        'email' => 'unknown@example.test',
        'token' => 'invalid-token',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->from('/reset-password/invalid-token')
            ->post('/reset-password', $payload)
            ->assertRedirect('/reset-password/invalid-token');
    }

    $this->post('/reset-password', $payload)->assertTooManyRequests();
});

test('password reset requests do not disclose account eligibility', function () {
    Notification::fake();
    $inactiveUser = User::factory()->inactive()->create();

    $inactiveResponse = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $inactiveUser->email,
    ]);
    $unknownResponse = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => 'unknown@example.test',
    ]);

    $inactiveResponse->assertRedirect('/forgot-password')->assertSessionHas('status');
    $unknownResponse->assertRedirect('/forgot-password')->assertSessionHas('status');
    Notification::assertNothingSent();
});

test('an eligible user can reset their password', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);

    $response = $this->post('/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertRedirect('/login');
    expect(Hash::check('new-secure-password', $user->refresh()->password))->toBeTrue();
});

test('an inactive user cannot reset their password', function () {
    $user = User::factory()->inactive()->create([
        'password' => Hash::make('original-password'),
    ]);
    $token = Password::broker()->createToken($user);

    $response = $this->from("/reset-password/{$token}")->post('/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertRedirect("/reset-password/{$token}")->assertSessionHasErrors('email');
    expect(Hash::check('original-password', $user->refresh()->password))->toBeTrue();
});

test('an invited user can set a password without being logged in', function () {
    $user = User::factory()->create([
        'invited_at' => now(),
        'password' => Hash::make('temporary-password'),
    ]);
    $token = Password::broker()->createToken($user);

    $response = $this->post("/invitation/{$token}/password", [
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertRedirect('/login')->assertSessionHas('status');
    $this->assertGuest();
    expect(Hash::check('new-secure-password', $user->refresh()->password))->toBeTrue()
        ->and($user->invitation_accepted_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'user_invitation_accepted')->where('causer_id', $user->id)->count())->toBe(1);
});

test('password setup rejects users who were not invited', function () {
    $user = User::factory()->create([
        'password' => Hash::make('original-password'),
    ]);
    $token = Password::broker()->createToken($user);

    $response = $this->from("/invitation/{$token}")->post("/invitation/{$token}/password", [
        'email' => $user->email,
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ]);

    $response->assertRedirect("/invitation/{$token}")->assertSessionHasErrors('email');
    expect(Hash::check('original-password', $user->refresh()->password))->toBeTrue();
});

test('an inactive representative is logged out on the next protected request', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get('/orientation')->assertRedirect('/login');
    $this->assertGuest();
});

test('an inactive administrator is logged out without changing the Filament login', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->assertGuest();
    $this->get('/admin/login')->assertOk();
});

test('an accepted invitation cannot be reused with another reset token', function () {
    $user = User::factory()->create([
        'invited_at' => now(),
        'password' => Hash::make('temporary-password'),
    ]);
    $invitationToken = Password::broker()->createToken($user);

    $this->post("/invitation/{$invitationToken}/password", [
        'email' => $user->email,
        'password' => 'accepted-password',
        'password_confirmation' => 'accepted-password',
    ])->assertRedirect('/login');

    $laterResetToken = Password::broker()->createToken($user->refresh());

    $this->from("/invitation/{$laterResetToken}")
        ->post("/invitation/{$laterResetToken}/password", [
            'email' => $user->email,
            'password' => 'unexpected-password',
            'password_confirmation' => 'unexpected-password',
        ])
        ->assertSessionHasErrors('email');

    expect(Hash::check('accepted-password', $user->refresh()->password))->toBeTrue();
});
