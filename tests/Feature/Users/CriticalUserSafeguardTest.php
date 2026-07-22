<?php

use App\Actions\Users\DeleteUser;
use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('role demotion is atomic and preserves one active super administrator', function () {
    $first = User::factory()->create();
    $first->assignRole(UserRoleName::SuperAdmin->value);
    $second = User::factory()->create();
    $second->assignRole(UserRoleName::SuperAdmin->value);
    $this->actingAs($first);

    Livewire::test(EditUser::class, ['record' => $second->id])
        ->fillForm(['role' => UserRoleName::ProgrammeAdmin->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($second->refresh()->hasRole(UserRoleName::ProgrammeAdmin->value))->toBeTrue()
        ->and(User::role(UserRoleName::SuperAdmin->value)->where('is_active', true)->count())->toBe(1)
        ->and(Activity::query()->where('event', 'user_role_changed')->where('subject_id', $second->id)->count())->toBe(1);
});

test('a stale administrator cannot delete the final active super administrator', function () {
    $first = User::factory()->create();
    $first->assignRole(UserRoleName::SuperAdmin->value);
    $second = User::factory()->create();
    $second->assignRole(UserRoleName::SuperAdmin->value);
    $delete = app(DeleteUser::class);

    expect($delete->handle($second, $first))->toBeTrue()
        ->and(fn () => $delete->handle($first, $second))->toThrow(AuthorizationException::class)
        ->and($first->fresh()->trashed())->toBeFalse()
        ->and(User::role(UserRoleName::SuperAdmin->value)->where('is_active', true)->count())->toBe(1)
        ->and(Activity::query()->where('event', 'user_deleted')->count())->toBe(1);
});
