<?php

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\DeliveryMethods\Pages\CreateDeliveryMethod;
use App\Filament\Admin\Resources\DeliveryMethods\Pages\ListDeliveryMethods;
use App\Filament\Admin\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Admin\Resources\Departments\Pages\EditDepartment;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Admin\Resources\SessionDurations\Pages\CreateSessionDuration;
use App\Filament\Admin\Resources\SessionDurations\Pages\ListSessionDurations;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($this->administrator);
});

test('an administrator can create and search bilingual departments', function () {
    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'title_en' => 'Human Resources',
            'title_ar' => 'الموارد البشرية',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $department = Department::query()->where('title_en', 'Human Resources')->firstOrFail();

    expect($department->created_by)->toBe($this->administrator->id)
        ->and($department->updated_by)->toBe($this->administrator->id);

    Livewire::test(ListDepartments::class)
        ->searchTable('الموارد')
        ->assertCanSeeTableRecords([$department]);
});

test('department titles are required', function () {
    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'title_en' => null,
            'title_ar' => null,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title_en' => 'required',
            'title_ar' => 'required',
        ]);
});

test('reference forms provide localized guidance', function () {
    app()->setLocale('ar');

    Livewire::test(CreateDepartment::class)
        ->assertSee(__('admin.forms.departments.sections.details'))
        ->assertSee(__('admin.forms.departments.helpers.is_active'));

    Livewire::test(CreateDeliveryMethod::class)
        ->assertSee(__('admin.forms.delivery_methods.sections.details'))
        ->assertSee(__('admin.forms.delivery_methods.helpers.is_active'));

    Livewire::test(CreateSessionDuration::class)
        ->assertSee(__('admin.forms.session_durations.sections.details'))
        ->assertSee(__('admin.forms.session_durations.helpers.is_custom'));
});

test('departments can be soft deleted and restored', function () {
    $department = Department::factory()->create();

    Livewire::test(EditDepartment::class, ['record' => $department->id])
        ->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertSoftDeleted($department);
    expect($department->fresh()->updated_by)->toBe($this->administrator->id);

    Livewire::test(EditDepartment::class, ['record' => $department->id])
        ->callAction(RestoreAction::class)
        ->assertNotified();

    expect($department->fresh()->trashed())->toBeFalse()
        ->and($department->fresh()->updated_by)->toBe($this->administrator->id);
});

test('session durations validate minutes and enforce one active custom option', function () {
    SessionDuration::factory()->custom()->create([
        'is_active' => true,
        'sort_order' => 1,
    ]);

    Livewire::test(CreateSessionDuration::class)
        ->fillForm([
            'title_en' => 'Another duration',
            'title_ar' => 'مدة أخرى',
            'duration_minutes' => 0,
            'is_custom' => false,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['duration_minutes' => 'min']);

    Livewire::test(CreateSessionDuration::class)
        ->fillForm([
            'title_en' => 'Another custom duration',
            'title_ar' => 'مدة مخصصة أخرى',
            'duration_minutes' => null,
            'is_custom' => true,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['is_custom']);
});

test('the custom duration validation message is localized in Arabic', function () {
    app()->setLocale('ar');
    SessionDuration::factory()->custom()->create(['is_active' => true]);

    Livewire::test(CreateSessionDuration::class)
        ->fillForm([
            'title_en' => 'Another custom duration',
            'title_ar' => 'مدة مخصصة أخرى',
            'is_custom' => true,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['is_custom'])
        ->assertSee(__('admin.validation.one_active_custom_duration'));
});

test('new ordered reference records append to the current order', function () {
    SessionDuration::factory()->create(['sort_order' => 7]);
    DeliveryMethod::factory()->create(['sort_order' => 4]);

    Livewire::test(CreateSessionDuration::class)
        ->fillForm([
            'title_en' => 'Five hours',
            'title_ar' => 'خمس ساعات',
            'duration_minutes' => 300,
            'is_custom' => false,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateDeliveryMethod::class)
        ->fillForm([
            'title_en' => 'Hybrid',
            'title_ar' => 'مدمج',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(SessionDuration::query()->where('title_en', 'Five hours')->value('sort_order'))->toBe(8)
        ->and(DeliveryMethod::query()->where('title_en', 'Hybrid')->value('sort_order'))->toBe(5);
});

test('durations and delivery methods can be reordered', function () {
    $durations = collect([
        SessionDuration::factory()->create(['sort_order' => 1]),
        SessionDuration::factory()->create(['sort_order' => 2]),
        SessionDuration::factory()->create(['sort_order' => 3]),
    ]);
    $methods = collect([
        DeliveryMethod::factory()->create(['sort_order' => 1]),
        DeliveryMethod::factory()->create(['sort_order' => 2]),
    ]);

    Livewire::test(ListSessionDurations::class)
        ->call('reorderTable', $durations->pluck('id')->reverse()->values()->all());
    Livewire::test(ListDeliveryMethods::class)
        ->call('reorderTable', $methods->pluck('id')->reverse()->values()->all());

    expect($durations[2]->fresh()->sort_order)->toBe(1)
        ->and($durations[0]->fresh()->sort_order)->toBe(3)
        ->and($durations[0]->fresh()->updated_by)->toBe($this->administrator->id)
        ->and($methods[1]->fresh()->sort_order)->toBe(1)
        ->and($methods[0]->fresh()->sort_order)->toBe(2);
});

test('representatives cannot access reference administration', function () {
    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->actingAs($representative);

    $this->get('/admin/departments')->assertForbidden();
    $this->get('/admin/session-durations')->assertForbidden();
    $this->get('/admin/delivery-methods')->assertForbidden();
});

test('historical sessions retain soft deleted reference relationships', function () {
    $session = OrientationSession::factory()->create();
    $department = $session->department;
    $duration = $session->sessionDuration;
    $method = $session->deliveryMethod;

    $department->delete();
    $duration->delete();
    $method->delete();

    $session->refresh();

    expect($session->department?->is($department))->toBeTrue()
        ->and($session->sessionDuration?->is($duration))->toBeTrue()
        ->and($session->deliveryMethod?->is($method))->toBeTrue();
});
