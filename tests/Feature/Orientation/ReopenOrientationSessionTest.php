<?php

use App\Actions\Orientation\ReopenOrientationSession;
use App\Enums\OrientationSessionStatus;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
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
    $this->reopen = app(ReopenOrientationSession::class);
});

test('an administrator can reopen a submitted session without changing its details', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $department = Department::factory()->create();
    $duration = SessionDuration::factory()->create(['is_custom' => true]);
    $method = DeliveryMethod::factory()->create();
    $representative = User::factory()->create(['department_id' => $department->id]);
    $submitter = User::factory()->create();
    $presenter = Presenter::factory()->create(['name_en' => 'Historical Presenter']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $department->id,
        'submitted_by_user_id' => $submitter->id,
        'representative_user_id' => $representative->id,
        'representative_name' => null,
        'topics' => "Welcome\nPolicies",
        'session_duration_id' => $duration->id,
        'custom_duration' => '75 minutes',
        'delivery_method_id' => $method->id,
        'created_by' => $representative->id,
    ]);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);
    $createdAt = $session->created_at;

    $reopened = $this->reopen->handle($session, $this->administrator);

    expect($reopened->status)->toBe(OrientationSessionStatus::Draft)
        ->and($reopened->submitted_at)->toBeNull()
        ->and($reopened->submitted_by_user_id)->toBeNull()
        ->and($reopened->updated_by)->toBe($this->administrator->id)
        ->and($reopened->orientation_programme_id)->toBe($programme->id)
        ->and($reopened->department_id)->toBe($department->id)
        ->and($reopened->representative_user_id)->toBe($representative->id)
        ->and($reopened->representative_name)->toBeNull()
        ->and($reopened->load('presenters')->presenterNames('en'))->toBe('Historical Presenter')
        ->and($reopened->topics)->toBe("Welcome\nPolicies")
        ->and($reopened->session_duration_id)->toBe($duration->id)
        ->and($reopened->custom_duration)->toBe('75 minutes')
        ->and($reopened->delivery_method_id)->toBe($method->id)
        ->and($reopened->created_by)->toBe($representative->id)
        ->and($reopened->created_at->equalTo($createdAt))->toBeTrue();

    $activity = Activity::query()->where('event', 'orientation_session_reopened')->sole();

    expect($activity->causer_id)->toBe($this->administrator->id)
        ->and($activity->subject_id)->toBe($session->id)
        ->and($activity->properties->toArray())->toBe([
            'programme_id' => $programme->id,
            'department_id' => $department->id,
            'from' => 'submitted',
            'to' => 'draft',
        ]);
});

test('a representative cannot reopen a submitted session', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $representative->department_id,
    ]);

    expect(fn () => $this->reopen->handle($session, $representative))
        ->toThrow(AuthorizationException::class);

    expect($session->refresh()->status)->toBe(OrientationSessionStatus::Submitted)
        ->and(Activity::query()->where('event', 'orientation_session_reopened')->exists())->toBeFalse();
});

test('reopening requires a programme that is accepting submissions', function (string $state) {
    $programme = match ($state) {
        'scheduled' => OrientationProgramme::factory()->open()->create([
            'submission_opens_at' => now()->addDay(),
            'submission_closes_at' => now()->addWeek(),
        ]),
        'elapsed' => OrientationProgramme::factory()->open()->create([
            'submission_opens_at' => now()->subWeek(),
            'submission_closes_at' => now()->subDay(),
        ]),
        'closed' => OrientationProgramme::factory()->closed()->create(),
    };
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    expect(fn () => $this->reopen->handle($session, $this->administrator))
        ->toThrow(DomainException::class);

    expect($session->refresh()->status)->toBe(OrientationSessionStatus::Submitted)
        ->and($session->submitted_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'orientation_session_reopened')->exists())->toBeFalse();
})->with(['scheduled', 'elapsed', 'closed']);

test('a stale repeated reopen is rejected without another audit event', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);

    $this->reopen->handle($session, $this->administrator);

    expect(fn () => $this->reopen->handle($session, $this->administrator))
        ->toThrow(DomainException::class);

    expect(Activity::query()->where('event', 'orientation_session_reopened')->count())->toBe(1);
});

test('a soft deleted submitted session cannot be reopened', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
    ]);
    $session->delete();

    expect(fn () => $this->reopen->handle($session, $this->administrator))
        ->toThrow(AuthorizationException::class);

    expect(Activity::query()->where('event', 'orientation_session_reopened')->exists())->toBeFalse();
});

test('a reopened session returns to the representative correction flow', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $presenter = Presenter::factory()->create(['name_en' => 'Existing Presenter']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $representative->department_id,
        'representative_name' => null,
    ]);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    $this->reopen->handle($session, $this->administrator);

    $this->actingAs($representative)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Draft available')
        ->assertSee('Existing Presenter')
        ->assertSee('Save draft')
        ->assertSee('Submit session');
});
