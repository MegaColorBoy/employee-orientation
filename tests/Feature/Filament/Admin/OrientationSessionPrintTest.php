<?php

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

function attachAdminPrintPresenter(OrientationSession $session, array $attributes): Presenter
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
});

test('administrator print routes enforce authentication and administrator access', function () {
    $programme = OrientationProgramme::factory()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    $this->get(route('admin.orientation-sessions.print', $session))->assertRedirect('/login');
    $this->get(route('admin.orientation-sessions.print-programme', $programme))->assertRedirect('/login');

    $representative = User::factory()->create(['department_id' => $session->department_id]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    $this->actingAs($representative)
        ->get(route('admin.orientation-sessions.print', $session))
        ->assertForbidden();
    $this->get(route('admin.orientation-sessions.print-programme', $programme))->assertForbidden();
});

test('an administrator can print an individual draft or submitted session', function (string $factoryState) {
    $programme = OrientationProgramme::factory()->create(['title_en' => 'Annual Programme']);
    $department = Department::factory()->create(['title_en' => 'People Department']);
    $duration = SessionDuration::factory()->create(['title_en' => 'One hour']);
    $method = DeliveryMethod::factory()->create(['title_en' => 'In person']);
    $factory = OrientationSession::factory();

    if ($factoryState === 'submitted') {
        $factory = $factory->submitted();
    }

    $session = $factory->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'representative_name' => null,
        'topics' => "Welcome\nPolicies",
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);
    attachAdminPrintPresenter($session, ['name_en' => 'Session Presenter']);

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print', $session))
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('/images/moca-logo.png', false)
        ->assertSee('Annual Programme')
        ->assertSee('People Department')
        ->assertSee('Session Presenter')
        ->assertSeeInOrder(['Welcome', 'Policies'])
        ->assertSee('One hour')
        ->assertSee('In person')
        ->assertSee($session->status->label())
        ->assertSee('window.print()', false)
        ->assertSee('@media print', false);
})->with(['draft', 'submitted']);

test('deleted sessions are not printable through the administrator route', function () {
    $session = OrientationSession::factory()->submitted()->create();
    $session->delete();

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print', $session->id))
        ->assertNotFound();
});

test('legacy consolidated printing includes submitted sessions only by default', function () {
    $programme = OrientationProgramme::factory()->create(['title_en' => 'Selected Programme']);
    $submitted = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Submitted Presenter',
    ]);
    $draft = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Draft Presenter',
    ]);
    $other = OrientationSession::factory()->submitted()->create([
        'representative_name' => 'Other Programme Presenter',
    ]);
    $deleted = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Deleted Presenter',
    ]);
    $deleted->delete();

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print-programme', $programme))
        ->assertOk()
        ->assertSee('Selected Programme')
        ->assertSee($submitted->representative_name)
        ->assertDontSee($draft->representative_name)
        ->assertDontSee($other->representative_name)
        ->assertDontSee($deleted->representative_name)
        ->assertSee('Only submitted sessions are included in this report.');
});

test('drafts are included in consolidated printing only when explicitly requested', function () {
    $programme = OrientationProgramme::factory()->create();
    $submitted = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Submitted Presenter',
    ]);
    $draft = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Draft Presenter',
    ]);

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print-programme', [
            'orientationProgramme' => $programme,
            'include_drafts' => 1,
        ]))
        ->assertOk()
        ->assertSee($submitted->representative_name)
        ->assertSee($draft->representative_name)
        ->assertSee('Draft sessions are included in this report.');
});

test('consolidated sessions use deterministic department order', function () {
    $programme = OrientationProgramme::factory()->create();
    $firstDepartment = Department::factory()->create();
    $secondDepartment = Department::factory()->create();
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $secondDepartment->id,
        'representative_name' => 'Second Presenter',
    ]);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $firstDepartment->id,
        'representative_name' => 'First Presenter',
    ]);

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print-programme', $programme))
        ->assertOk()
        ->assertSeeInOrder(['First Presenter', 'Second Presenter']);
});

test('administrator print localizes Arabic and escapes session content', function () {
    $programme = OrientationProgramme::factory()->create(['title_ar' => 'البرنامج الإداري']);
    $department = Department::factory()->create(['title_ar' => 'إدارة الاختبار']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'representative_name' => null,
        'topics' => "<script>alert('x')</script>\nسياسات العمل",
    ]);
    attachAdminPrintPresenter($session, ['name_ar' => '<script>presenter</script>']);

    $this->actingAs($this->administrator)
        ->withSession(['locale' => 'ar'])
        ->get(route('admin.orientation-sessions.print', $session))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('<bdi dir="auto">البرنامج الإداري</bdi>', false)
        ->assertSee('<bdi dir="auto">&lt;script&gt;presenter&lt;/script&gt;</bdi>', false)
        ->assertSee('<bdi dir="ltr">', false)
        ->assertSee('البرنامج الإداري')
        ->assertSee('إدارة الاختبار')
        ->assertSee('&lt;script&gt;presenter&lt;/script&gt;', false)
        ->assertSee('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', false)
        ->assertDontSee('<script>presenter</script>', false);
});

test('historical reference labels remain available in administrator print', function () {
    $programme = OrientationProgramme::factory()->create(['title_en' => 'Historical Programme']);
    $department = Department::factory()->create(['title_en' => 'Historical Department']);
    $duration = SessionDuration::factory()->create(['title_en' => 'Historical Duration']);
    $method = DeliveryMethod::factory()->create(['title_en' => 'Historical Method']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);
    $department->delete();
    $duration->delete();
    $method->delete();

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print', $session))
        ->assertOk()
        ->assertSee('Historical Department')
        ->assertSee('Historical Duration')
        ->assertSee('Historical Method');
});

test('the consolidated print view handles a programme without sessions', function () {
    $programme = OrientationProgramme::factory()->create();

    $this->actingAs($this->administrator)
        ->get(route('admin.orientation-sessions.print-programme', $programme))
        ->assertOk()
        ->assertSee('No orientation sessions match this report.');
});

test('the consolidated print form explains its options in Arabic', function () {
    app()->setLocale('ar');
    $this->actingAs($this->administrator);

    Livewire::test(ListOrientationSessions::class)
        ->mountAction('printProgramme')
        ->assertMountedActionModalSee([
            __('admin.orientation_sessions.actions.print_programme.description'),
            __('admin.orientation_sessions.actions.print_programme.programme_helper'),
            __('admin.orientation_sessions.actions.print_programme.include_drafts_helper'),
        ]);
});

test('Filament exposes individual and consolidated print actions', function () {
    $programme = OrientationProgramme::factory()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);
    $this->actingAs($this->administrator);

    Livewire::test(ListOrientationSessions::class)
        ->assertActionHasUrl(
            TestAction::make('print')->table($session),
            route('admin.orientation-sessions.print', $session),
        )
        ->assertActionShouldOpenUrlInNewTab(TestAction::make('print')->table($session))
        ->assertActionExists('printProgramme')
        ->callAction('printProgramme', data: [
            'programme_id' => $programme->id,
            'include_drafts' => true,
        ])
        ->assertRedirect(route('admin.orientation-sessions.print-programme', [
            'orientationProgramme' => $programme,
            'include_drafts' => 1,
        ]));

    Livewire::test(ViewOrientationSession::class, ['record' => $session->id])
        ->assertActionHasUrl('print', route('admin.orientation-sessions.print', $session))
        ->assertActionShouldOpenUrlInNewTab('print');

    expect(OrientationSessionResource::getUrl('index'))->toContain('/admin/orientation-sessions');
});
