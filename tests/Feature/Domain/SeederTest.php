<?php

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\Presenter;
use App\Models\SessionDuration;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DeliveryMethodSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\PresenterSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SessionDurationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('default database seeding includes all reference data and is idempotent', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->count())->toBe(3)
        ->and(Permission::query()->count())->toBe(count(PermissionName::cases()))
        ->and(SessionDuration::query()->count())->toBe(7)
        ->and(DeliveryMethod::query()->count())->toBe(3)
        ->and(Department::query()->count())->toBe(13)
        ->and(Presenter::query()->count())->toBe(5);
});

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

test('department seeding matches the source form and is idempotent', function () {
    $this->seed(DepartmentSeeder::class);
    $department = Department::query()->where('title_ar', 'إدارة التحول الرقمي')->firstOrFail();
    $department->delete();
    $this->seed(DepartmentSeeder::class);

    expect(Department::query()->count())->toBe(13)
        ->and(Department::query()->where('is_active', true)->count())->toBe(13)
        ->and(Department::query()->orderBy('id')->pluck('title_ar')->all())->toBe([
            'إدارة التحول الرقمي',
            'إدارة الخدمات المالية',
            'إدارة الشؤون الإدارية',
            'إدارة العقود والمشتريات',
            'إدارة العلاقات الحكومية والمراسم',
            'إدارة الفعاليات والمحتوى الإبداعي - فريق الإعلام',
            'إدارة الفعاليات والمحتوى الإبداعي - فريق التسويق والمحتوى الإبداعي',
            'إدارة الفعاليات والمحتوى الإبداعي - فريق الفعاليات',
            'إدارة خدمات الموارد البشرية',
            'إدارة خدمات الموارد البشرية - مركز التجربة المتكاملة',
            'مكتب إدارة النتائج',
            'مكتب الأمن السيبراني',
            'فريق إدارة المشاريع',
        ])
        ->and($department->fresh()->trashed())->toBeFalse();
});

test('presenter seeding is idempotent without overwriting managed records', function () {
    $this->seed(PresenterSeeder::class);
    $presenter = Presenter::query()->where('employee_id', 'PRES-001')->firstOrFail();
    $presenter->update(['name_en' => 'Administrator maintained name']);
    Presenter::query()->where('employee_id', 'PRES-002')->firstOrFail()->delete();

    $this->seed(PresenterSeeder::class);

    expect(Presenter::withTrashed()->count())->toBe(5)
        ->and($presenter->fresh()->name_en)->toBe('Administrator maintained name')
        ->and(Presenter::withTrashed()->where('employee_id', 'PRES-002')->firstOrFail()->trashed())->toBeTrue()
        ->and(Presenter::query()->where('is_active', true)->count())->toBe(4);
});
