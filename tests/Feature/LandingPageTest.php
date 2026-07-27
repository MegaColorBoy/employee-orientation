<?php

use App\Enums\UserRoleName;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('the landing page presents both localized access portals', function () {
    config()->set('authentication.mode', 'local');

    $this->get('/')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('/images/moca-logo.png', false)
        ->assertSee('Choose your workspace')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('href="'.url('/admin/login').'"', false);

    $this->post(route('locale.update', 'ar'))->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('اختر مساحة العمل')
        ->assertSee('المتابعة بصفة ممثل الإدارة')
        ->assertSee('فتح بوابة الإدارة');
});

test('authenticated users are redirected to their role workspace', function (UserRoleName $role, string $destination) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect($destination);
})->with([
    'department representative' => [UserRoleName::DepartmentRepresentative, '/orientation'],
    'programme administrator' => [UserRoleName::ProgrammeAdmin, '/admin'],
    'super administrator' => [UserRoleName::SuperAdmin, '/admin'],
]);
