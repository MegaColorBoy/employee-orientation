<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

function draftRepresentative(array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    return $user;
}

test('a representative can create a normalized draft for their department', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create(['is_custom' => true]);
    $method = DeliveryMethod::factory()->create();

    $this->actingAs($user)
        ->post('/orientation/draft', [
            'representative_name' => '  Alex Presenter  ',
            'topics' => " Welcome \r\n\r\n Policies  \n Benefits ",
            'session_duration_id' => $duration->id,
            'custom_duration' => '  75 minutes  ',
            'delivery_method_id' => $method->id,
            'department_id' => Department::factory()->create()->id,
            'orientation_programme_id' => OrientationProgramme::factory()->create()->id,
            'status' => OrientationSessionStatus::Submitted->value,
            'submitted_by_user_id' => User::factory()->create()->id,
        ])
        ->assertRedirect(route('orientation'))
        ->assertSessionHas('status', 'Draft saved successfully.');

    $session = OrientationSession::query()->sole();

    expect($session->orientation_programme_id)->toBe($programme->id)
        ->and($session->department_id)->toBe($user->department_id)
        ->and($session->representative_name)->toBe('Alex Presenter')
        ->and($session->topics)->toBe("Welcome\nPolicies\nBenefits")
        ->and($session->session_duration_id)->toBe($duration->id)
        ->and($session->custom_duration)->toBe('75 minutes')
        ->and($session->delivery_method_id)->toBe($method->id)
        ->and($session->status)->toBe(OrientationSessionStatus::Draft)
        ->and($session->submitted_at)->toBeNull()
        ->and($session->submitted_by_user_id)->toBeNull()
        ->and($session->created_by)->toBe($user->id)
        ->and($session->updated_by)->toBe($user->id);

    $activity = Activity::query()->where('event', 'orientation_session_draft_saved')->sole();

    expect($activity->causer_id)->toBe($user->id)
        ->and($activity->subject_id)->toBe($session->id)
        ->and($activity->properties->get('changed_fields'))->toContain('topics')
        ->and($activity->properties->toArray())->not->toHaveKey('topics');
});

test('a representative can save an incomplete draft', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();

    $this->actingAs($user)
        ->post('/orientation/draft', [])
        ->assertRedirect(route('orientation'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('orientation_sessions', [
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'representative_name' => null,
        'topics' => null,
        'status' => OrientationSessionStatus::Draft->value,
    ]);
});

test('saving updates the existing department draft and preserves selected inactive references', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->inactive()->create();
    $method = DeliveryMethod::factory()->inactive()->create();
    $session = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'session_duration_id' => $duration->id,
        'delivery_method_id' => $method->id,
    ]);

    $this->actingAs($user)
        ->post('/orientation/draft', [
            'representative_name' => 'Updated Presenter',
            'session_duration_id' => $duration->id,
            'delivery_method_id' => $method->id,
        ])
        ->assertRedirect(route('orientation'))
        ->assertSessionHasNoErrors();

    expect(OrientationSession::query()->count())->toBe(1)
        ->and($session->refresh()->representative_name)->toBe('Updated Presenter')
        ->and($session->session_duration_id)->toBe($duration->id)
        ->and($session->delivery_method_id)->toBe($method->id);
});

test('a non-custom duration clears contradictory custom duration data', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $duration = SessionDuration::factory()->create(['is_custom' => false]);

    $this->actingAs($user)
        ->post('/orientation/draft', [
            'session_duration_id' => $duration->id,
            'custom_duration' => 'Should not persist',
        ])
        ->assertSessionHasNoErrors();

    expect(OrientationSession::query()->sole()->custom_duration)->toBeNull();
});

test('new inactive references cannot be selected', function (string $field, string $factory) {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();
    $reference = $factory::factory()->inactive()->create();

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/draft', [$field => $reference->id])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors($field);

    expect(OrientationSession::query()->exists())->toBeFalse();
})->with([
    'duration' => ['session_duration_id', SessionDuration::class],
    'delivery method' => ['delivery_method_id', DeliveryMethod::class],
]);

test('draft saving rechecks the submission window', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create([
        'submission_opens_at' => now()->subWeek(),
        'submission_closes_at' => now()->subDay(),
    ]);

    $this->actingAs($user)
        ->from('/orientation')
        ->post('/orientation/draft', ['representative_name' => 'Too Late'])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors('form');

    expect(OrientationSession::query()->exists())->toBeFalse();
});

test('a submitted session cannot be overwritten as a draft', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->submitted()->create([
        'orientation_programme_id' => $programme->id,
        'department_id' => $user->department_id,
        'representative_name' => 'Original Presenter',
    ]);

    $this->actingAs($user)
        ->post('/orientation/draft', ['representative_name' => 'Changed Presenter'])
        ->assertForbidden();

    expect($session->refresh()->representative_name)->toBe('Original Presenter')
        ->and($session->status)->toBe(OrientationSessionStatus::Submitted);
});

test('draft feedback uses the active Arabic locale', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->post('/orientation/draft', [])
        ->assertSessionHas('status', 'تم حفظ المسودة بنجاح.');
});

test('supplied draft fields receive localized validation', function () {
    $user = draftRepresentative(['department_id' => Department::factory()]);
    OrientationProgramme::factory()->open()->create();

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->from('/orientation')
        ->post('/orientation/draft', [
            'representative_name' => ['not text'],
            'topics' => str_repeat('x', 10001),
            'session_duration_id' => 'not an id',
        ])
        ->assertRedirect('/orientation')
        ->assertSessionHasErrors([
            'representative_name' => 'يجب أن يكون حقل ممثل الإدارة نصاً.',
            'topics' => 'يجب ألا يتجاوز حقل المواضيع عدد 10000 حرفاً.',
            'session_duration_id' => 'قيمة حقل مدة الجلسة غير صالحة.',
        ]);

    expect(OrientationSession::query()->exists())->toBeFalse();
});
