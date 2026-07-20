<?php

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\SessionDuration;
use Database\Seeders\DeliveryMethodSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SessionDurationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('role and permission seeding is complete and idempotent', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(RoleAndPermissionSeeder::class);

    expect(Role::query()->count())->toBe(3)
        ->and(Permission::query()->count())->toBe(count(PermissionName::cases()))
        ->and(Role::findByName(UserRoleName::SuperAdmin->value)->permissions)->toHaveCount(count(PermissionName::cases()))
        ->and(Role::findByName(UserRoleName::DepartmentRepresentative->value)
            ->hasPermissionTo(PermissionName::SubmitDepartmentOrientationSession->value))->toBeTrue();
});

test('reference data seeding is complete and idempotent', function () {
    $this->seed(SessionDurationSeeder::class);
    $this->seed(DeliveryMethodSeeder::class);
    $this->seed(SessionDurationSeeder::class);
    $this->seed(DeliveryMethodSeeder::class);

    expect(SessionDuration::query()->count())->toBe(7)
        ->and(SessionDuration::query()->where('is_custom', true)->count())->toBe(1)
        ->and(DeliveryMethod::query()->count())->toBe(3);
});
