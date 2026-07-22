<?php

use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\User;
use App\Support\DatabaseException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a department has only one session per programme', function () {
    $programme = OrientationProgramme::factory()->create();
    $department = Department::factory()->create();

    OrientationSession::factory()->create([
        'orientation_programme_id' => $programme,
        'department_id' => $department,
    ]);

    try {
        OrientationSession::factory()->create([
            'orientation_programme_id' => $programme,
            'department_id' => $department,
        ]);
        $this->fail('Expected the duplicate session constraint to fail.');
    } catch (QueryException $exception) {
        expect(DatabaseException::isUniqueViolation($exception, 'orientation_sessions'))->toBeTrue();
    }
});

test('only one orientation programme can be open', function () {
    OrientationProgramme::factory()->open()->create();

    expect(fn () => OrientationProgramme::factory()->open()->create())
        ->toThrow(QueryException::class);
});

test('usernames are unique when populated', function () {
    User::factory()->create(['username' => 'representative']);

    expect(fn () => User::factory()->create([
        'username' => 'representative',
    ]))->toThrow(QueryException::class);
});

test('oidc identities are unique when populated', function () {
    $identity = [
        'oidc_issuer' => 'https://identity.example.test',
        'oidc_subject' => 'subject-123',
    ];

    User::factory()->create($identity);

    expect(fn () => User::factory()->create($identity))->toThrow(QueryException::class);
});

test('deleting an actor does not delete business records', function () {
    $actor = User::factory()->create();
    $department = Department::factory()->create(['created_by' => $actor]);

    $actor->forceDelete();

    expect($department->fresh())->not->toBeNull()
        ->and($department->fresh()->created_by)->toBeNull();
});
