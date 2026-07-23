<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

function submissionRepresentative(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    return $user;
}

test('a representative can submit a complete session directly', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();
    $presenters = Presenter::factory()->count(2)->sequence(
        ['name_en' => 'Zain Presenter', 'name_ar' => 'زين'],
        ['name_en' => 'Amina Presenter', 'name_ar' => 'أمينة'],
    )->create();

    $this->actingAs($user)
        ->post('/orientation/submit', [
            'presenter_ids' => $presenters->modelKeys(),
            'topics' => "Welcome\r\n\r\n Policies ",
            'session_duration_id' => $duration->id,
            'custom_duration' => 'Ignored value',
            'delivery_method_id' => $method->id,
            'department_id' => Department::factory()->create()->id,
            'orientation_programme_id' => OrientationProgramme::factory()->create()->id,
            'status' => OrientationSessionStatus::Draft->value,
        ])
        ->assertRedirect(route('orientation'))
        ->assertSessionHas('status', 'Session submitted successfully.');

    $session = OrientationSession::query()->sole();

    expect($session->orientation_programme_id)->toBe($programme->id)
        ->and($session->department_id)->toBe($user->department_id)
        ->and($session->representative_name)->toBeNull()
        ->and($session->presenterNames('en'))->toBe('Amina Presenter, Zain Presenter')
        ->and($session->presenterNames('ar'))->toBe('أمينة, زين')
        ->and($session->topics)->toBe("Welcome\nPolicies")
        ->and($session->custom_duration)->toBeNull()
        ->and($session->status)->toBe(OrientationSessionStatus::Submitted)
        ->and($session->submitted_at)->not->toBeNull()
        ->and($session->submitted_by_user_id)->toBe($user->id)
        ->and($session->created_by)->toBe($user->id)
        ->and($session->updated_by)->toBe($user->id);

    $activity = Activity::query()->where('event', 'orientation_session_submitted')->sole();

    expect($activity->causer_id)->toBe($user->id)
        ->and($activity->subject_id)->toBe($session->id)
        ->and($activity->properties->get('programme_id'))->toBe($programme->id)
        ->and($activity->properties->toArray())->not->toHaveKey('topics');
});

test('submission requires all final fields', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors([
            'presenter_ids',
            'topics',
            'session_duration_id',
            'delivery_method_id',
        ]);

    expect(OrientationSession::query()->exists())->toBeFalse();
});

test('submission requires a value for a custom duration', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create(['is_custom' => true]);
    $method = DeliveryMethod::factory()->create();
    $presenter = Presenter::factory()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'Welcome',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('custom_duration');

    expect(OrientationSession::query()->exists())->toBeFalse();
});

test('an existing draft can be submitted with its selected inactive references', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->inactive()->create();
    $method = DeliveryMethod::factory()->inactive()->create();
    $presenter = Presenter::factory()->create();
    $session = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);

    $this->actingAs($user)
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'Welcome',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertSessionHasNoErrors();

    expect(OrientationSession::query()->count())->toBe(1)
        ->and($session->refresh()->status)->toBe(OrientationSessionStatus::Submitted);
});

test('submission rechecks the programme window without changing the draft', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create([
        'submission_closes_at' => now()->subMinute(),
    ]);
    $session = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
    ]);
    $presenter = Presenter::factory()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'Welcome',
            'session_duration_id' => $session->session_duration_id,
            'delivery_method_id' => $session->delivery_method_id,
        ])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('form');

    expect($session->refresh()->status)->toBe(OrientationSessionStatus::Draft)
        ->and(Activity::query()->where('event', 'orientation_session_submitted')->exists())->toBeFalse();
});

test('repeated submission is controlled and does not create another event', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
    ]);
    $presenter = Presenter::factory()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'Welcome',
            'session_duration_id' => $session->session_duration_id,
            'delivery_method_id' => $session->delivery_method_id,
        ])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('form');

    expect(Activity::query()->where('event', 'orientation_session_submitted')->exists())->toBeFalse();
});

test('a submitted session is displayed in detail without editable controls', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()->create([
        'title_en' => 'People Department',
    ])]);
    $programme = OrientationProgramme::factory()->open()->create(['title_en' => 'July Programme']);
    $duration = SessionDuration::factory()->create(['title_en' => 'One hour']);
    $method = DeliveryMethod::factory()->create(['title_en' => 'In person']);
    $presenter = Presenter::factory()->create(['name_en' => 'Alex Presenter']);
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'submitted_by_user_id' => $user->id,
        'representative_name' => null,
        'topics' => "<script>alert('x')</script>\nWorkplace policies",
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);
    $session->presenters()->attach($presenter, [
        'presenter_employee_id' => $presenter->employee_id,
        'presenter_name_en' => $presenter->name_en,
        'presenter_name_ar' => $presenter->name_ar,
    ]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Submitted session details')
        ->assertSee('Alex Presenter')
        ->assertSee('Workplace policies')
        ->assertSee('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', false)
        ->assertSee('One hour')
        ->assertSee('In person')
        ->assertDontSee('name="presenter_ids[]"', false)
        ->assertDontSee('Submit session');
});

test('a legacy submitted session without pivots remains visible after its programme is closed', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->closed()->create(['title_en' => 'Completed Programme']);
    OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'representative_name' => 'Historical Presenter',
    ]);

    $this->actingAs($user)
        ->get('/orientation')
        ->assertOk()
        ->assertSee('Completed Programme')
        ->assertSee('Historical Presenter')
        ->assertSee('Session submitted');
});

test('submission feedback is localized in Arabic', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();
    $presenter = Presenter::factory()->create();

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'الترحيب',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertSessionHas('status', 'تم تقديم الجلسة بنجاح.');
});

test('submission rejects inactive presenters', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $presenter = Presenter::factory()->create(['is_active' => false]);
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'presenter_ids' => [$presenter->id],
            'topics' => 'Welcome',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('presenter_ids');
});

test('submission accepts at most ten presenters', function (int $count, bool $valid) {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $presenters = Presenter::factory()->count($count)->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();
    OperationalRecipient::factory()->create();

    $response = $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/submit', [
            'presenter_ids' => $presenters->modelKeys(),
            'topics' => 'Welcome',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ]);

    $valid
        ? $response->assertSessionHasNoErrors()
        : $response->assertSessionHasErrors('presenter_ids');
})->with([
    'ten presenters' => [10, true],
    'eleven presenters' => [11, false],
]);

test('submitted presenter names remain the saved snapshots after catalogue changes', function () {
    $user = submissionRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $presenter = Presenter::factory()->create([
        'name_en' => 'Original Name',
        'name_ar' => 'الاسم الأصلي',
    ]);
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();

    $this->actingAs($user)->post('/orientation/submit', [
        'presenter_ids' => [$presenter->id],
        'topics' => 'Welcome',
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ])->assertSessionHasNoErrors();

    $presenter->update(['name_en' => 'Renamed', 'name_ar' => 'اسم جديد']);
    $session = OrientationSession::query()->sole()->refresh()->load('presenters');

    expect($session->presenterNames('en'))->toBe('Original Name')
        ->and($session->presenterNames('ar'))->toBe('الاسم الأصلي');
});
