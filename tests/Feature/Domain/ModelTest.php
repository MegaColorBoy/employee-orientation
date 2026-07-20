<?php

use App\Enums\OrientationSessionStatus;
use App\Enums\ProgrammeStatus;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('domain models expose their relationships', function () {
    expect((new Department)->users())->toBeInstanceOf(HasMany::class)
        ->and((new Department)->orientationSessions())->toBeInstanceOf(HasMany::class)
        ->and((new OrientationProgramme)->orientationSessions())->toBeInstanceOf(HasMany::class)
        ->and((new OrientationSession)->programme())->toBeInstanceOf(BelongsTo::class)
        ->and((new OrientationSession)->department())->toBeInstanceOf(BelongsTo::class)
        ->and((new OrientationSession)->sessionDuration())->toBeInstanceOf(BelongsTo::class)
        ->and((new OrientationSession)->deliveryMethod())->toBeInstanceOf(BelongsTo::class)
        ->and((new User)->department())->toBeInstanceOf(BelongsTo::class);
});

test('domain attributes are cast to their expected types', function () {
    $programme = OrientationProgramme::factory()->create();
    $session = OrientationSession::factory()->create();
    $duration = SessionDuration::factory()->create();
    $deliveryMethod = DeliveryMethod::factory()->create();
    $user = User::factory()->create();

    expect($programme->status)->toBe(ProgrammeStatus::Draft)
        ->and($programme->submission_opens_at)->toBeInstanceOf(DateTimeInterface::class)
        ->and($session->status)->toBe(OrientationSessionStatus::Draft)
        ->and($duration->is_custom)->toBeBool()
        ->and($duration->duration_minutes)->toBeInt()
        ->and($deliveryMethod->is_active)->toBeBool()
        ->and($user->is_active)->toBeBool();
});

test('business records use soft deletion', function () {
    $department = Department::factory()->create();

    $department->delete();

    expect(Department::find($department->id))->toBeNull()
        ->and(Department::withTrashed()->find($department->id))->not->toBeNull();
});
