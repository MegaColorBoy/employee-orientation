<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole(UserRoleName::SuperAdmin->value);
    $this->programmeAdmin = User::factory()->create();
    $this->programmeAdmin->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->representative = User::factory()->withDepartment()->create();
    $this->representative->assignRole(UserRoleName::DepartmentRepresentative->value);
});

test('administrative model policies follow their dedicated permissions', function (string $modelClass, string $permission) {
    $record = $modelClass::factory()->create();

    foreach (['viewAny', 'create'] as $ability) {
        expect($this->programmeAdmin->can($ability, $modelClass))->toBeTrue()
            ->and($this->representative->can($ability, $modelClass))->toBeFalse();
    }

    foreach (['view', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
        expect($this->programmeAdmin->can($ability, $record))->toBeTrue()
            ->and($this->representative->can($ability, $record))->toBeFalse();
    }

    expect($this->programmeAdmin->can($permission))->toBeTrue();
})->with([
    'departments' => [Department::class, PermissionName::ManageDepartments->value],
    'session durations' => [SessionDuration::class, PermissionName::ManageReferenceData->value],
    'delivery methods' => [DeliveryMethod::class, PermissionName::ManageReferenceData->value],
    'programmes' => [OrientationProgramme::class, PermissionName::ManageProgrammes->value],
]);

test('representatives can access only their own department draft', function () {
    $ownDraft = OrientationSession::factory()->create([
        'department_id' => $this->representative->department_id,
    ]);
    $otherDraft = OrientationSession::factory()->create();
    $submitted = OrientationSession::factory()->submitted()->create([
        'department_id' => $this->representative->department_id,
    ]);

    expect($this->representative->can('viewAny', OrientationSession::class))->toBeFalse()
        ->and($this->representative->can('create', OrientationSession::class))->toBeTrue()
        ->and($this->representative->can('view', $ownDraft))->toBeTrue()
        ->and($this->representative->can('update', $ownDraft))->toBeTrue()
        ->and($this->representative->can('submit', $ownDraft))->toBeTrue()
        ->and($this->representative->can('view', $otherDraft))->toBeFalse()
        ->and($this->representative->can('update', $submitted))->toBeFalse()
        ->and($this->representative->can('submit', $submitted))->toBeFalse();
});

test('session administration uses dedicated permissions and state', function () {
    $draft = OrientationSession::factory()->create();
    $submitted = OrientationSession::factory()->submitted()->create();

    expect($this->programmeAdmin->can('viewAny', OrientationSession::class))->toBeTrue()
        ->and($this->programmeAdmin->can('view', $draft))->toBeTrue()
        ->and($this->programmeAdmin->can('update', $draft))->toBeFalse()
        ->and($this->programmeAdmin->can('reopen', $draft))->toBeFalse()
        ->and($this->programmeAdmin->can('reopen', $submitted))->toBeTrue()
        ->and($this->programmeAdmin->can('export', OrientationSession::class))->toBeTrue()
        ->and($this->programmeAdmin->can('delete', $submitted))->toBeFalse()
        ->and($this->superAdmin->can('delete', $submitted))->toBeTrue()
        ->and($this->superAdmin->can('forceDelete', $submitted))->toBeFalse()
        ->and($submitted->status)->toBe(OrientationSessionStatus::Submitted);
});

test('programme administrators can manage representatives but not administrators', function () {
    $targetRepresentative = User::factory()->create();
    $targetRepresentative->assignRole(UserRoleName::DepartmentRepresentative->value);

    expect($this->programmeAdmin->can('viewAny', User::class))->toBeTrue()
        ->and($this->programmeAdmin->can('view', $targetRepresentative))->toBeTrue()
        ->and($this->programmeAdmin->can('update', $targetRepresentative))->toBeTrue()
        ->and($this->programmeAdmin->can('assignRole', [$targetRepresentative, UserRoleName::DepartmentRepresentative]))->toBeTrue()
        ->and($this->programmeAdmin->can('view', $this->superAdmin))->toBeFalse()
        ->and($this->programmeAdmin->can('update', $this->programmeAdmin))->toBeFalse()
        ->and($this->programmeAdmin->can('assignRole', [$targetRepresentative, UserRoleName::SuperAdmin]))->toBeFalse();
});

test('the last active super administrator cannot be disabled deleted or demoted', function () {
    expect($this->superAdmin->can('deactivate', $this->superAdmin))->toBeFalse()
        ->and($this->superAdmin->can('delete', $this->superAdmin))->toBeFalse();

    $otherSuperAdmin = User::factory()->create();
    $otherSuperAdmin->assignRole(UserRoleName::SuperAdmin->value);

    expect($this->superAdmin->can('deactivate', $otherSuperAdmin))->toBeTrue()
        ->and($this->superAdmin->can('delete', $otherSuperAdmin))->toBeTrue()
        ->and($this->superAdmin->can('assignRole', [$otherSuperAdmin, UserRoleName::ProgrammeAdmin]))->toBeTrue();
});
