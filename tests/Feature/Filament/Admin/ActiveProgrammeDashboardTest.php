<?php

use App\Enums\UserRoleName;
use App\Filament\Admin\Widgets\ActiveProgrammeWidget;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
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

test('dashboard metrics use active departments and live current programme sessions only', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $otherProgramme = OrientationProgramme::factory()->closed()->create();
    $submittedDepartment = Department::factory()->create();
    $draftDepartment = Department::factory()->create();
    $notStartedDepartment = Department::factory()->create();
    $deletedSessionDepartment = Department::factory()->create();
    $otherProgrammeDepartment = Department::factory()->create();
    $inactiveDepartment = Department::factory()->inactive()->create();
    $deletedDepartment = Department::factory()->create();
    $deletedDepartment->delete();

    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $submittedDepartment->id,
    ]);
    OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $draftDepartment->id,
    ]);
    $deletedSession = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $deletedSessionDepartment->id,
    ]);
    $deletedSession->delete();
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $otherProgramme->id,
        'department_id' => $otherProgrammeDepartment->id,
    ]);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $inactiveDepartment->id,
    ]);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $deletedDepartment->id,
    ]);

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSeeInOrder([
            'Active departments', '5',
            'Submitted', '1',
            'Drafts', '1',
            'Not started', '3',
            'Completion', '20%',
        ]);

    expect(OrientationSession::withTrashed()->count())->toBe(6);
});

test('completion percentage rounds to the nearest whole number', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $departments = Department::factory()->count(3)->create();

    foreach ($departments->take(2) as $department) {
        OrientationSession::factory()->submitted()->create([
            'orientation_programme_id' => $programme->id,
            'department_id' => $department->id,
        ]);
    }

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSeeInOrder([
            'Active departments', '3',
            'Submitted', '2',
            'Not started', '1',
            'Completion', '67%',
        ]);
});

test('dashboard handles an open programme with no active departments', function () {
    OrientationProgramme::factory()->open()->create();
    Department::factory()->inactive()->create();

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSeeInOrder(['Active departments', '0', 'Completion', '0%'])
        ->assertSee('There are no active departments.');
});

test('dashboard metrics remain visible for scheduled and elapsed open programmes', function (array $dates, string $description) {
    OrientationProgramme::factory()->open()->create($dates);
    Department::factory()->create();

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSee($description)
        ->assertSeeInOrder(['Active departments', '1', 'Not started', '1']);
})->with([
    'scheduled' => [[
        'submission_opens_at' => now()->addDay(),
        'submission_closes_at' => now()->addWeek(),
    ], 'The programme is open, but its submission window has not started.'],
    'elapsed' => [[
        'submission_opens_at' => now()->subWeek(),
        'submission_closes_at' => now()->subDay(),
    ], 'The programme is open, but its submission window has elapsed.'],
]);

test('dashboard visibility follows session monitoring permission', function () {
    expect(ActiveProgrammeWidget::canView())->toBeTrue();

    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->actingAs($representative);

    expect(ActiveProgrammeWidget::canView())->toBeFalse();
});

test('dashboard metrics and programme title localize in Arabic', function () {
    app()->setLocale('ar');
    $programme = OrientationProgramme::factory()->open()->create(['title_ar' => 'البرنامج الحالي']);
    $department = Department::factory()->create();
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
    ]);

    Livewire::test(ActiveProgrammeWidget::class)
        ->assertSee('برنامج التعريف النشط')
        ->assertSee('البرنامج الحالي')
        ->assertSeeInOrder([
            'الإدارات النشطة', '1',
            'المقدمة', '1',
            'المسودات', '0',
            'لم تبدأ', '0',
            'نسبة الإنجاز', '100%',
        ]);
});
