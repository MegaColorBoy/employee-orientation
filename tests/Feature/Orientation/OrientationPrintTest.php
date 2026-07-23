<?php

use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

function printRepresentative(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    return $user;
}

test('guests and programme administrators cannot use the representative print route', function () {
    $this->get('/orientation/print')->assertRedirect('/login');

    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    $this->actingAs($administrator)
        ->get('/orientation/print')
        ->assertForbidden();
});

test('a representative can print their submitted session', function () {
    $user = printRepresentative(['department_id' => Department::factory()->create([
        'title_en' => 'People Department',
    ])]);
    $programme = OrientationProgramme::factory()->open()->create(['title_en' => 'July Programme']);
    $duration = SessionDuration::factory()->create(['title_en' => 'Custom duration', 'is_custom' => true]);
    $method = DeliveryMethod::factory()->create(['title_en' => 'In person']);
    $presenter = Presenter::factory()->create(['name_en' => 'Alex Presenter']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'submitted_by_user_id' => $user->id,
        'representative_name' => null,
        'topics' => "Welcome\nPolicies",
        'session_duration_id' => $duration->id,
        'custom_duration' => '75 minutes',
        'delivery_method_id' => $method->id,
    ]);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    $this->actingAs($user)
        ->get('/orientation/print')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('/images/moca-logo.png', false)
        ->assertSee('July Programme')
        ->assertSee('People Department')
        ->assertSee('Alex Presenter')
        ->assertSeeInOrder(['Welcome', 'Policies'])
        ->assertSee('Custom duration')
        ->assertSee('75 minutes')
        ->assertSee('In person')
        ->assertSee('Submitted')
        ->assertSee('window.print()', false)
        ->assertSee('@media print', false);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('href="'.route('orientation.print').'"', false);
});

test('drafts and another departments sessions are not printable', function () {
    $user = printRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
    ]);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'representative_name' => 'Other Department Presenter',
    ]);

    $this->actingAs($user)
        ->from('/orientation')
        ->get('/orientation/print')
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('form');

    $this->get('/orientation')
        ->assertOk()
        ->assertDontSee('href="'.route('orientation.print').'"', false)
        ->assertDontSee('Other Department Presenter');
});

test('a legacy closed programme submission without pivots remains printable', function () {
    $user = printRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->closed()->create(['title_en' => 'Completed Programme']);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'representative_name' => 'Historical Presenter',
    ]);

    $this->actingAs($user)
        ->get('/orientation/print')
        ->assertOk()
        ->assertSee('Completed Programme')
        ->assertSee('Historical Presenter');
});

test('an open programme takes precedence over an older closed submission', function () {
    $user = printRepresentative(['department_id' => Department::factory()]);
    $closedProgramme = OrientationProgramme::factory()->closed()->create();
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $closedProgramme->id,
        'department_id' => $user->department_id,
        'representative_name' => 'Old Presenter',
    ]);
    OrientationProgramme::factory()->open()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->get('/orientation/print')
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('form');
});

test('the Arabic print view is RTL and safely escapes submitted content', function () {
    $user = printRepresentative(['department_id' => Department::factory()->create([
        'title_en' => 'People',
        'title_ar' => 'إدارة الموارد البشرية',
    ])]);
    $programme = OrientationProgramme::factory()->open()->create([
        'title_en' => 'Current Programme',
        'title_ar' => 'البرنامج الحالي',
    ]);
    $presenter = Presenter::factory()->create([
        'name_en' => 'Presenter',
        'name_ar' => '<script>presenter</script>',
    ]);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'representative_name' => null,
        'topics' => "<script>alert('x')</script>\nسياسات العمل",
    ]);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->get('/orientation/print')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('<bdi dir="auto">&lt;script&gt;presenter&lt;/script&gt;</bdi>', false)
        ->assertSee('<bdi dir="auto">سياسات العمل</bdi>', false)
        ->assertSee('<bdi dir="ltr">', false)
        ->assertSee('جلسة تعريف الإدارة')
        ->assertSee('البرنامج الحالي')
        ->assertSee('إدارة الموارد البشرية')
        ->assertSee('&lt;script&gt;presenter&lt;/script&gt;', false)
        ->assertSee('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', false)
        ->assertDontSee('<script>presenter</script>', false);
});

test('soft-deleted historical references retain their labels in print', function () {
    $user = printRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create(['title_en' => 'Historical duration']);
    $method = DeliveryMethod::factory()->create(['title_en' => 'Historical method']);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);
    $duration->delete();
    $method->delete();

    $this->actingAs($user)
        ->get('/orientation/print')
        ->assertOk()
        ->assertSee('Historical duration')
        ->assertSee('Historical method');
});
