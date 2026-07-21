<?php

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Mail\InvitationQueuedForAdminMail;
use App\Mail\UserInvitationMail;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->superAdmin = User::factory()->create();
    $this->superAdmin->assignRole(UserRoleName::SuperAdmin->value);
    $this->actingAs($this->superAdmin);
});

test('a super administrator can list users', function () {
    $users = User::factory()->count(2)->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($users);
});

test('an administrator can create a representative with a local password', function () {
    $department = Department::factory()->create();

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Department Representative',
            'username' => 'department.rep',
            'email' => 'representative@example.test',
            'role' => UserRoleName::DepartmentRepresentative->value,
            'department_id' => $department->id,
            'is_active' => true,
            'local_login_enabled' => true,
            'password' => 'generated-local-password',
            'password_confirmation' => 'generated-local-password',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $user = User::query()->where('email', 'representative@example.test')->firstOrFail();

    expect($user->hasRole(UserRoleName::DepartmentRepresentative->value))->toBeTrue()
        ->and($user->department_id)->toBe($department->id)
        ->and($user->created_by)->toBe($this->superAdmin->id)
        ->and(Hash::check('generated-local-password', $user->password))->toBeTrue();
});

test('the password generator fills both password fields', function () {
    Livewire::test(CreateUser::class)
        ->callAction(TestAction::make('generatePassword')->schemaComponent('password'))
        ->assertFormSet(function (array $state): bool {
            return is_string($state['password'])
                && strlen($state['password']) === 20
                && $state['password_confirmation'] === $state['password'];
        });
});

test('an administrator can update a representative without replacing the password', function () {
    $user = User::factory()->withDepartment()->create(['password' => Hash::make('existing-password')]);
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->fillForm([
            'name' => 'Updated Representative',
            'password' => null,
            'password_confirmation' => null,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($user->refresh()->name)->toBe('Updated Representative')
        ->and(Hash::check('existing-password', $user->password))->toBeTrue();
});

test('an administrator can soft delete a representative', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('delete')->table($user))
        ->assertNotified();

    $this->assertSoftDeleted($user);
});

test('a programme administrator sees and manages representatives only', function () {
    $programmeAdmin = User::factory()->create();
    $programmeAdmin->assignRole(UserRoleName::ProgrammeAdmin->value);
    $representative = User::factory()->create();
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $this->actingAs($programmeAdmin);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$representative])
        ->assertCanNotSeeTableRecords([$this->superAdmin, $programmeAdmin]);
});

test('an administrator can send and resend an invitation from the user table', function () {
    Mail::fake();
    $user = User::factory()->withDepartment()->create();
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);
    $component = Livewire::test(ListUsers::class);

    $component
        ->assertActionVisible(TestAction::make('sendInvitation')->table($user))
        ->callAction(TestAction::make('sendInvitation')->table($user))
        ->assertNotified('Invitation queued');

    expect($user->refresh()->hasPendingInvitation())->toBeTrue();
    Mail::assertQueued(UserInvitationMail::class);
    Mail::assertQueued(InvitationQueuedForAdminMail::class);

    Mail::fake();
    $component
        ->assertActionVisible(TestAction::make('resendInvitation')->table($user))
        ->callAction(TestAction::make('resendInvitation')->table($user))
        ->assertNotified('Invitation requeued');

    Mail::assertQueued(UserInvitationMail::class);
});

test('an administrator can use confirmed account access actions', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRoleName::DepartmentRepresentative->value);
    $component = Livewire::test(ListUsers::class);

    $component->callAction(TestAction::make('deactivate')->table($user))->assertNotified();
    expect($user->refresh()->is_active)->toBeFalse();

    $component->callAction(TestAction::make('activate')->table($user))->assertNotified();
    expect($user->refresh()->is_active)->toBeTrue();

    $component->callAction(TestAction::make('disableLocalLogin')->table($user))->assertNotified();
    expect($user->refresh()->local_login_enabled)->toBeFalse();

    $component->callAction(TestAction::make('enableLocalLogin')->table($user))->assertNotified();
    expect($user->refresh()->local_login_enabled)->toBeTrue();
});
