<?php

use App\Actions\Users\ChangeUserAccess;
use App\Enums\UserRoleName;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->representative = User::factory()->create();
    $this->representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->access = app(ChangeUserAccess::class);
});

test('an administrator can manage representative account access', function () {
    $this->access->deactivate($this->representative, $this->administrator);
    expect($this->representative->refresh()->is_active)->toBeFalse();

    $this->access->activate($this->representative, $this->administrator);
    expect($this->representative->refresh()->is_active)->toBeTrue();

    $this->access->disableLocalLogin($this->representative, $this->administrator);
    expect($this->representative->refresh()->local_login_enabled)->toBeFalse();

    $this->access->enableLocalLogin($this->representative, $this->administrator);
    expect($this->representative->refresh()->local_login_enabled)->toBeTrue()
        ->and(Activity::query()->where('subject_id', $this->representative->id)->count())->toBe(4);
});

test('a programme administrator cannot change another administrator access', function () {
    $target = User::factory()->create();
    $target->assignRole(UserRoleName::ProgrammeAdmin->value);

    expect(fn () => $this->access->deactivate($target, $this->administrator))
        ->toThrow(AuthorizationException::class);
});

test('only a super administrator can reset an oidc binding', function () {
    $this->representative->update([
        'oidc_issuer' => 'https://issuer.example.test',
        'oidc_subject' => 'subject-123',
    ]);

    expect(fn () => $this->access->resetOidcBinding($this->representative, $this->administrator))
        ->toThrow(AuthorizationException::class);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRoleName::SuperAdmin->value);
    $this->access->resetOidcBinding($this->representative, $superAdmin);

    expect($this->representative->refresh()->oidc_issuer)->toBeNull()
        ->and($this->representative->oidc_subject)->toBeNull();
});

test('account state failures use the active Arabic locale', function () {
    app()->setLocale('ar');

    expect(fn () => $this->access->activate($this->representative, $this->administrator))
        ->toThrow(DomainException::class, __('admin.exceptions.users.state_already_applied'));
});
