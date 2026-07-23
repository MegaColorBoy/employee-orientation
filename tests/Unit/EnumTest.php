<?php

use App\Enums\AuthenticationMethod;
use App\Enums\AuthenticationMode;
use App\Enums\OrientationSessionStatus;
use App\Enums\PermissionName;
use App\Enums\ProgrammeStatus;
use App\Enums\UserRoleName;

test('domain enum values remain stable', function () {
    expect(array_column(UserRoleName::cases(), 'value'))->toBe([
        'super_admin',
        'programme_admin',
        'department_representative',
    ])->and(array_column(ProgrammeStatus::cases(), 'value'))->toBe([
        'draft',
        'open',
        'closed',
        'archived',
    ])->and(array_column(OrientationSessionStatus::cases(), 'value'))->toBe([
        'draft',
        'submitted',
    ])->and(array_column(AuthenticationMode::cases(), 'value'))->toBe([
        'local',
        'hybrid',
        'oidc',
    ])->and(array_column(AuthenticationMethod::cases(), 'value'))->toBe([
        'local',
        'oidc',
    ])->and(PermissionName::cases())->toHaveCount(11);
});

test('domain enums provide localized labels', function () {
    expect(ProgrammeStatus::Open->label('en'))->toBe('Open')
        ->and(ProgrammeStatus::Open->label('ar'))->toBe('مفتوح')
        ->and(UserRoleName::ProgrammeAdmin->label('en'))->toBe('Programme administrator')
        ->and(OrientationSessionStatus::Submitted->label('en'))->toBe('Submitted');
});
