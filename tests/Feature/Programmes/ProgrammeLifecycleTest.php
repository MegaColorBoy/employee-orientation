<?php

use App\Actions\Programmes\ProgrammeLifecycle;
use App\Enums\ProgrammeStatus;
use App\Enums\UserRoleName;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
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
    $this->lifecycle = app(ProgrammeLifecycle::class);
});

test('an administrator can operate the complete programme lifecycle', function () {
    $programme = OrientationProgramme::factory()->create();

    $this->lifecycle->open($programme, $this->administrator);
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Open)
        ->and($programme->updated_by)->toBe($this->administrator->id);

    $this->lifecycle->close($programme, $this->administrator);
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Closed);

    $this->lifecycle->archive($programme, $this->administrator);
    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Archived)
        ->and(Activity::query()->where('subject_id', $programme->id)->count())->toBe(3)
        ->and(Activity::query()->where('event', 'programme_opened')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'programme_closed')->exists())->toBeTrue()
        ->and(Activity::query()->where('event', 'programme_archived')->exists())->toBeTrue();
});

test('opening requires a valid submission window', function (?string $opensAt, ?string $closesAt) {
    $programme = OrientationProgramme::factory()->create([
        'submission_opens_at' => $opensAt,
        'submission_closes_at' => $closesAt,
    ]);

    expect(fn () => $this->lifecycle->open($programme, $this->administrator))
        ->toThrow(DomainException::class);
})->with([
    'missing opening date' => [null, '2026-08-02 09:00:00'],
    'missing closing date' => ['2026-08-02 09:00:00', null],
    'reversed dates' => ['2026-08-03 09:00:00', '2026-08-02 09:00:00'],
    'equal dates' => ['2026-08-02 09:00:00', '2026-08-02 09:00:00'],
]);

test('only one programme can be open', function () {
    OrientationProgramme::factory()->open()->create();
    $draft = OrientationProgramme::factory()->create();

    expect(fn () => $this->lifecycle->open($draft, $this->administrator))
        ->toThrow(DomainException::class, 'Another orientation programme is already open.');

    expect($draft->refresh()->status)->toBe(ProgrammeStatus::Draft);
});

test('invalid programme transitions are rejected', function () {
    $draft = OrientationProgramme::factory()->create();
    $open = OrientationProgramme::factory()->open()->create();

    expect(fn () => $this->lifecycle->close($draft, $this->administrator))->toThrow(DomainException::class)
        ->and(fn () => $this->lifecycle->archive($open, $this->administrator))->toThrow(DomainException::class);
});

test('representatives cannot transition programmes', function () {
    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $programme = OrientationProgramme::factory()->create();

    expect(fn () => $this->lifecycle->open($programme, $representative))
        ->toThrow(AuthorizationException::class);
});

test('submission availability respects status and dates', function () {
    $programme = OrientationProgramme::factory()->open()->create();

    expect($programme->isAcceptingSubmissions(now()))->toBeTrue()
        ->and($programme->isAcceptingSubmissions(now()->addWeeks(2)))->toBeFalse();

    $programme->update(['status' => ProgrammeStatus::Closed]);

    expect($programme->isAcceptingSubmissions(now()))->toBeFalse();
});

test('archived programmes are immutable and only drafts can be deleted', function () {
    $draft = OrientationProgramme::factory()->create();
    $open = OrientationProgramme::factory()->open()->create();
    $archived = OrientationProgramme::factory()->archived()->create();

    expect($this->administrator->can('delete', $draft))->toBeTrue()
        ->and($this->administrator->can('delete', $open))->toBeFalse()
        ->and($this->administrator->can('update', $archived))->toBeFalse();
});

test('an open programme without sessions can be reverted to draft', function () {
    $programme = OrientationProgramme::factory()->open()->create();

    $this->lifecycle->revertToDraft($programme, $this->administrator);

    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Draft)
        ->and($programme->updated_by)->toBe($this->administrator->id)
        ->and(Activity::query()
            ->where('subject_id', $programme->id)
            ->where('event', 'programme_reverted_to_draft')
            ->exists())->toBeTrue();
});

test('a programme with any orientation session cannot be reverted to draft', function () {
    $programme = OrientationProgramme::factory()->open()->create();
    $session = OrientationSession::factory()->create([
        'orientation_programme_id' => $programme->id,
    ]);
    $session->delete();

    expect(fn () => $this->lifecycle->revertToDraft($programme, $this->administrator))
        ->toThrow(DomainException::class, 'A programme with orientation sessions cannot be reverted to draft.');

    expect($programme->refresh()->status)->toBe(ProgrammeStatus::Open);
});

test('programme lifecycle failures use the active Arabic locale', function () {
    app()->setLocale('ar');
    OrientationProgramme::factory()->open()->create();
    $draft = OrientationProgramme::factory()->create();

    expect(fn () => $this->lifecycle->open($draft, $this->administrator))
        ->toThrow(DomainException::class, __('admin.exceptions.programmes.already_open'));
});
