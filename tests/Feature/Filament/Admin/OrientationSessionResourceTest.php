<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\OrientationSessions\OrientationSessionResource;
use App\Filament\Admin\Resources\OrientationSessions\Pages\ListOrientationSessions;
use App\Filament\Admin\Resources\OrientationSessions\Pages\ViewOrientationSession;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function attachResourcePresenter(OrientationSession $session, array $attributes): Presenter
{
    $presenter = Presenter::factory()->create($attributes);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    return $presenter;
}

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $this->actingAs($this->administrator);
});

test('administrators can list and view orientation sessions', function () {
    $draft = OrientationSession::factory()->create(['representative_name' => null]);
    $submitted = OrientationSession::factory()->submitted()->create(['representative_name' => null]);
    attachResourcePresenter($draft, ['name_en' => 'Draft Presenter']);
    attachResourcePresenter($submitted, ['name_en' => 'Submitted Presenter']);

    Livewire::test(ListOrientationSessions::class)
        ->assertCanSeeTableRecords([$draft, $submitted]);

    Livewire::test(ViewOrientationSession::class, ['record' => $submitted->id])
        ->assertOk()
        ->assertSee('Submitted Presenter')
        ->assertSee($submitted->programme->localizedTitle())
        ->assertSee($submitted->department->localizedTitle())
        ->assertSee('Submitted');
});

test('the orientation session resource is read only', function () {
    expect(array_keys(OrientationSessionResource::getPages()))->toBe(['index', 'view']);

    $session = OrientationSession::factory()->create();

    $this->get('/admin/orientation-sessions/create')->assertNotFound();
    $this->get("/admin/orientation-sessions/{$session->id}/edit")->assertNotFound();

    Livewire::test(ListOrientationSessions::class)
        ->assertTableActionExists('view')
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete');
});

test('representatives cannot access administrator session management', function () {
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $session = OrientationSession::factory()->create(['department_id' => $representative->department_id]);
    $this->actingAs($representative);

    $this->get('/admin/orientation-sessions')->assertForbidden();
    $this->get("/admin/orientation-sessions/{$session->id}")->assertForbidden();
});

test('administrators can search sessions by localized relationships and presenter', function (string $search) {
    $programme = OrientationProgramme::factory()->create([
        'title_en' => 'Autumn Programme',
        'title_ar' => 'البرنامج الخريفي',
    ]);
    $department = Department::factory()->create([
        'title_en' => 'People Department',
        'title_ar' => 'إدارة الموارد البشرية',
    ]);
    $matching = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'representative_name' => null,
    ]);
    attachResourcePresenter($matching, [
        'employee_id' => 'EMP-AMINA',
        'name_en' => 'Amina Presenter',
        'name_ar' => 'أمينة مقدمة الجلسة',
    ]);
    $other = OrientationSession::factory()->create();

    Livewire::test(ListOrientationSessions::class)
        ->searchTable($search)
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
})->with([
    'English programme' => ['Autumn Programme'],
    'Arabic programme' => ['البرنامج الخريفي'],
    'English department' => ['People Department'],
    'Arabic department' => ['إدارة الموارد البشرية'],
    'presenter' => ['Amina Presenter'],
    'presenter employee ID' => ['EMP-AMINA'],
]);

test('administrators can filter sessions by programme department and status', function () {
    $programme = OrientationProgramme::factory()->create();
    $department = Department::factory()->create();
    $matching = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
    ]);
    $wrongStatus = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
    ]);
    $wrongDepartment = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);
    $otherProgramme = OrientationSession::factory()->submitted()->create([
        'department_id' => $department->id,
    ]);

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('orientation_programme_id', $programme)
        ->assertCanSeeTableRecords([$matching, $wrongStatus, $wrongDepartment])
        ->assertCanNotSeeTableRecords([$otherProgramme]);

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('department_id', $department)
        ->assertCanSeeTableRecords([$matching, $otherProgramme])
        ->assertCanNotSeeTableRecords([$wrongStatus, $wrongDepartment]);

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('status', OrientationSessionStatus::Submitted)
        ->assertCanSeeTableRecords([$matching, $wrongDepartment, $otherProgramme])
        ->assertCanNotSeeTableRecords([$wrongStatus]);
});

test('legacy deleted sessions without pivots remain available for read only historical inspection', function () {
    $active = OrientationSession::factory()->create();
    $deleted = OrientationSession::factory()->submitted()->create();
    $deleted->delete();

    Livewire::test(ListOrientationSessions::class)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$deleted])
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$deleted])
        ->assertCanNotSeeTableRecords([$active]);

    Livewire::test(ViewOrientationSession::class, ['record' => $deleted->id])
        ->assertOk()
        ->assertSee($deleted->representative_name);
});

test('historical relationship labels remain visible in session details', function () {
    $programme = OrientationProgramme::factory()->create(['title_en' => 'Historical Programme']);
    $department = Department::factory()->create(['title_en' => 'Historical Department']);
    $duration = SessionDuration::factory()->create(['title_en' => 'Historical Duration']);
    $method = DeliveryMethod::factory()->create(['title_en' => 'Historical Method']);
    $submitter = User::factory()->create(['name' => 'Historical Submitter']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
        'submitted_by_user_id' => $submitter->id,
    ]);
    $programme->delete();
    $department->delete();
    $duration->delete();
    $method->delete();
    $submitter->delete();

    Livewire::test(ViewOrientationSession::class, ['record' => $session->id])
        ->assertOk()
        ->assertSee('Historical Programme')
        ->assertSee('Historical Department')
        ->assertSee('Historical Duration')
        ->assertSee('Historical Method')
        ->assertSee('Historical Submitter');
});

test('session management labels and values localize in Arabic', function () {
    app()->setLocale('ar');
    $programme = OrientationProgramme::factory()->create(['title_ar' => 'البرنامج الإداري']);
    $department = Department::factory()->create(['title_ar' => 'إدارة الاختبار']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
    ]);
    attachResourcePresenter($session, ['name_ar' => 'مقدم الجلسة']);

    Livewire::test(ListOrientationSessions::class)
        ->assertSee('جلسات التعريف')
        ->assertSee('البرنامج الإداري')
        ->assertSee('إدارة الاختبار')
        ->assertSee('مقدم');

    Livewire::test(ViewOrientationSession::class, ['record' => $session->id])
        ->assertSee('تفاصيل الجلسة')
        ->assertSee('معلومات التقديم');
});

test('session detail escapes presenter and topic markup', function () {
    $session = OrientationSession::factory()->create([
        'representative_name' => null,
        'topics' => "<script>alert('x')</script>\nPolicies",
    ]);
    attachResourcePresenter($session, ['name_en' => '<script>presenter</script>']);

    Livewire::test(ViewOrientationSession::class, ['record' => $session->id])
        ->assertSee('<script>presenter</script>')
        ->assertSee("<script>alert('x')</script>")
        ->assertDontSeeHtml('<script>presenter</script>')
        ->assertDontSeeHtml("<script>alert('x')</script>");
});

test('administrators can reopen an actionable submission from the table', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    Livewire::test(ListOrientationSessions::class)
        ->assertActionVisible(TestAction::make('reopen')->table($session))
        ->callAction(TestAction::make('reopen')->table($session))
        ->assertNotified('Orientation session reopened');

    expect($session->refresh()->status)->toBe(OrientationSessionStatus::Draft)
        ->and($session->submitted_at)->toBeNull()
        ->and($session->submitted_by_user_id)->toBeNull()
        ->and($session->updated_by)->toBe($this->administrator->id);
});

test('the reopen action is hidden when the session is not actionable', function () {
    $openProgramme = OrientationProgramme::factory()->open()->create();
    $draft = OrientationSession::factory()->create([
        'orientation_programme_id' => $openProgramme->id,
    ]);
    $closedProgramme = OrientationProgramme::factory()->closed()->create();
    $closedSubmission = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $closedProgramme->id,
    ]);
    $deletedSubmission = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $openProgramme->id,
    ]);
    $deletedSubmission->delete();

    Livewire::test(ListOrientationSessions::class)
        ->filterTable('trashed', true)
        ->assertActionHidden(TestAction::make('reopen')->table($draft))
        ->assertActionHidden(TestAction::make('reopen')->table($closedSubmission))
        ->assertActionHidden(TestAction::make('reopen')->table($deletedSubmission));
});

test('administrators can reopen a submission from its detail page', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    Livewire::test(ViewOrientationSession::class, ['record' => $session->id])
        ->assertActionVisible('reopen')
        ->callAction('reopen')
        ->assertNotified('Orientation session reopened')
        ->assertSee('Draft');

    expect($session->refresh()->status)->toBe(OrientationSessionStatus::Draft);
});

test('the reopen action localizes in Arabic', function () {
    app()->setLocale('ar');
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    Livewire::test(ListOrientationSessions::class)
        ->assertSee('إعادة فتح الجلسة')
        ->callAction(TestAction::make('reopen')->table($session))
        ->assertNotified('تمت إعادة فتح جلسة التعريف');
});
