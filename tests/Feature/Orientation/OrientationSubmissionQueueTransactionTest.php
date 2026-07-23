<?php

use App\Actions\Orientation\SubmitOrientationSession;
use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OperationalRecipient;
use App\Models\OrientationProgramme;
use App\Models\Presenter;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;

uses(DatabaseMigrations::class);

test('submission mail enters the database queue only after commit', function () {
    config(['queue.default' => 'database']);
    $this->seed(RoleAndPermissionSeeder::class);
    OrientationProgramme::factory()->open()->create();
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $activeRecipients = OperationalRecipient::factory()->count(2)->create();
    OperationalRecipient::factory()->create(['is_active' => false]);
    $presenter = Presenter::factory()->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();
    $submit = fn (): mixed => app(SubmitOrientationSession::class)->handle($representative, [
        'presenter_ids' => [$presenter->id],
        'topics' => 'Welcome and policies',
        'session_duration_id' => $duration->id,
        'custom_duration' => null,
        'delivery_method_id' => $method->id,
    ]);

    DB::beginTransaction();
    $submit();
    expect(DB::table('jobs')->count())->toBe(0);
    DB::rollBack();

    expect(DB::table('jobs')->count())->toBe(0);

    DB::transaction($submit);

    expect(DB::table('jobs')->count())->toBe($activeRecipients->count());
});
