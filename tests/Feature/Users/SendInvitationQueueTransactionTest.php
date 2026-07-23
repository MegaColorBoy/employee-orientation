<?php

use App\Actions\Users\SendUserInvitation;
use App\Enums\UserRoleName;
use App\Models\OperationalRecipient;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

uses(DatabaseMigrations::class);

test('invitation mail enters the encrypted database queue only after commit', function () {
    config([
        'app.url' => 'https://orientation.example.test',
        'queue.default' => 'database',
    ]);
    $this->seed(RoleAndPermissionSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $representative = User::factory()->withDepartment()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $activeRecipients = OperationalRecipient::factory()->count(2)->create();
    OperationalRecipient::factory()->create(['is_active' => false]);
    $broker = Mockery::mock(PasswordBroker::class);
    $broker->shouldReceive('createToken')->once()->andReturn('known-sensitive-invitation-token');
    Password::shouldReceive('broker')->once()->andReturn($broker);

    DB::beginTransaction();
    app(SendUserInvitation::class)->invite($representative, $administrator);

    expect(DB::table('jobs')->count())->toBe(0);

    DB::commit();

    $payloads = DB::table('jobs')->pluck('payload');

    expect($payloads)->toHaveCount(1 + $activeRecipients->count());
    foreach ($payloads as $payload) {
        expect($payload)
            ->not->toContain('known-sensitive-invitation-token')
            ->not->toContain('https://orientation.example.test/invitation/')
            ->and(json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command'])
            ->toBeString()
            ->not->toContain('UserInvitationMail');
    }
});

test('rolled back invitations do not persist tracking, tokens, or queue jobs', function () {
    config(['queue.default' => 'database']);
    $this->seed(RoleAndPermissionSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);
    $representative = User::factory()->withDepartment()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);

    DB::beginTransaction();
    app(SendUserInvitation::class)->invite($representative, $administrator);
    DB::rollBack();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('password_reset_tokens')->where('email', $representative->email)->exists())->toBeFalse()
        ->and($representative->refresh()->invitation_sent_at)->toBeNull();
});
