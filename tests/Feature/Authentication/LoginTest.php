<?php

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Filament\Admin\Pages\Auth\Login as FilamentLogin;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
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

test('an administrator can use real Filament login with the same local login evidence', function () {
    $administrator = User::factory()->create([
        'username' => 'panel.admin',
        'password' => Hash::make('secret-password'),
    ]);
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    Livewire::test(FilamentLogin::class)
        ->fillForm([
            'email' => 'PANEL.ADMIN',
            'password' => 'secret-password',
        ])
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($administrator);
    $administrator->refresh();

    expect($administrator->last_login_at)->not->toBeNull()
        ->and($administrator->last_local_login_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'local_login')->where('causer_id', $administrator->id)->count())->toBe(1);
});

test('Filament refuses local credentials whenever local authentication is unavailable', function (array $configuration) {
    config($configuration);
    $administrator = User::factory()->create(['password' => Hash::make('secret-password')]);
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    Livewire::test(FilamentLogin::class)
        ->fillForm([
            'email' => $administrator->email,
            'password' => 'secret-password',
        ])
        ->call('authenticate')
        ->assertHasErrors(['data.email']);

    $this->assertGuest();
    expect($administrator->refresh()->last_local_login_at)->toBeNull()
        ->and(Activity::query()->where('event', 'local_login')->exists())->toBeFalse();
})->with([
    'OIDC mode' => [['authentication.mode' => 'oidc']],
    'disabled local route' => [['authentication.local_login_route_enabled' => false]],
    'invalid mode' => [['authentication.mode' => 'invalid']],
]);

test('OIDC-only mode permits local emergency login only for a named super administrator', function () {
    config()->set('authentication.mode', 'oidc');
    $superAdministrator = User::factory()->create(['password' => Hash::make('secret-password')]);
    $superAdministrator->assignRole(UserRoleName::SuperAdmin->value);

    $this->post('/login', [
        'login' => $superAdministrator->email,
        'password' => 'secret-password',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($superAdministrator);
    expect(Activity::query()->where('event', 'local_login')->where('causer_id', $superAdministrator->id)->count())->toBe(1);
});

test('Filament refuses ineligible users and users without panel permission', function (string $condition) {
    $user = User::factory()->create(['password' => Hash::make('secret-password')]);

    match ($condition) {
        'inactive' => $user->update(['is_active' => false]),
        'local login disabled' => $user->update(['local_login_enabled' => false]),
        'deleted' => $user->delete(),
        'panel permission missing' => $user->assignRole(UserRoleName::DepartmentRepresentative->value),
    };

    if ($condition !== 'panel permission missing') {
        $user->assignRole(UserRoleName::ProgrammeAdmin->value);
    }

    Livewire::test(FilamentLogin::class)
        ->fillForm([
            'email' => $user->email,
            'password' => 'secret-password',
        ])
        ->call('authenticate')
        ->assertHasErrors(['data.email']);

    $this->assertGuest();
    expect(Activity::query()->where('event', 'local_login')->exists())->toBeFalse();
})->with(['inactive', 'local login disabled', 'deleted', 'panel permission missing']);

test('only users with panel permission can access Filament', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    $this->actingAs($administrator)->get('/admin')->assertOk();

    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    $this->actingAs($representative)->get('/admin')->assertForbidden();
});

test('the Arabic login page is localized and uses RTL direction', function () {
    $response = $this->withSession(['locale' => 'ar'])->get('/login');

    $response->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('بداية واثقة تبدأ من هنا.')
        ->assertSee('اسم المستخدم أو البريد الإلكتروني')
        ->assertSee('تسجيل الدخول')
        ->assertSee('action="'.route('locale.update', 'en').'"', false)
        ->assertDontSee('auth.login.', false);
});

test('the login language switch stores Arabic and returns to the login page', function () {
    $this->from('/login')->post(route('locale.update', 'ar'))
        ->assertRedirect('/login');

    $this->get('/login')
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('English');
});

test('failed login validation is localized in Arabic', function () {
    $response = $this->withSession(['locale' => 'ar'])->from('/login')->post('/login', [
        'login' => 'unknown@example.test',
        'password' => 'incorrect-password',
    ]);

    $response->assertRedirect('/login')
        ->assertSessionHasErrors(['login' => 'بيانات الدخول غير متطابقة مع سجلاتنا.']);

    $this->get('/login')
        ->assertSee('بيانات الدخول غير متطابقة مع سجلاتنا.')
        ->assertSee('aria-describedby="login-error"', false);
});

test('unauthorized login JSON errors are localized in Arabic', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret-password'),
    ]);

    $this->withSession(['locale' => 'ar'])
        ->postJson('/login', [
            'login' => $user->email,
            'password' => 'secret-password',
        ])
        ->assertForbidden()
        ->assertExactJson(['message' => 'حسابك غير مخول بالدخول إلى هذا التطبيق.']);

    $this->assertGuest();
});
