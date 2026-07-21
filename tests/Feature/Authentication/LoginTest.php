<?php

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('an administrator can log in with an email address', function () {
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    $previousSessionId = session()->getId();

    $response = $this->post('/login', [
        'login' => 'ADMIN@EXAMPLE.TEST',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($previousSessionId);

    $user->refresh();

    expect($user->last_login_at)->not->toBeNull()
        ->and($user->last_local_login_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'local_login')->where('causer_id', $user->id)->count())->toBe(1);
});

test('a representative can log in with a username', function () {
    $user = User::factory()->create([
        'username' => 'department.rep',
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    $response = $this->post('/login', [
        'login' => 'DEPARTMENT.REP',
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/orientation');
    $this->assertAuthenticatedAs($user);
    $this->get('/orientation')->assertOk();
});

test('inactive users cannot log in', function () {
    $user = User::factory()->inactive()->create([
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);

    $response = $this->from('/login')->post('/login', [
        'login' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/login')->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('users with local login disabled cannot log in', function () {
    $user = User::factory()->create([
        'local_login_enabled' => false,
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);

    $response = $this->from('/login')->post('/login', [
        'login' => $user->username,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/login')->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('a user without an application role is logged out after authentication', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret-password'),
    ]);

    $response = $this->post('/login', [
        'login' => $user->email,
        'password' => 'secret-password',
    ]);

    $response->assertRedirect('/login')->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('local login is unavailable when globally disabled', function () {
    config()->set('authentication.local_login_route_enabled', false);

    $this->get('/login')->assertNotFound();

    $user = User::factory()->create([
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole(UserRoleName::ProgrammeAdmin->value);

    $this->post('/login', [
        'login' => $user->email,
        'password' => 'secret-password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('the representative page requires its permission', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/orientation')->assertForbidden();

    $user->givePermissionTo(PermissionName::SubmitDepartmentOrientationSession->value);

    $this->get('/orientation')->assertOk();
});

test('the Filament login remains available', function () {
    $this->get('/admin/login')->assertOk();
});

test('only users with panel permission can access Filament', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    $this->actingAs($administrator)->get('/admin')->assertOk();

    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    $this->actingAs($representative)->get('/admin')->assertForbidden();
});
