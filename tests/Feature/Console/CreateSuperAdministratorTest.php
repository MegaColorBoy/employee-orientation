<?php

use App\Enums\UserRoleName;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('the command creates a secured super administrator', function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->artisan('app:create-super-admin', [
        '--name' => 'System Administrator',
        '--email' => 'ADMIN@EXAMPLE.TEST',
        '--username' => 'SYSTEM.ADMIN',
        '--password' => 'secure-command-password',
    ])->assertSuccessful();

    $user = User::query()->firstOrFail();

    expect($user->name)->toBe('System Administrator')
        ->and($user->email)->toBe('admin@example.test')
        ->and($user->username)->toBe('system.admin')
        ->and($user->is_active)->toBeTrue()
        ->and($user->local_login_enabled)->toBeTrue()
        ->and($user->hasRole(UserRoleName::SuperAdmin->value))->toBeTrue()
        ->and(Hash::check('secure-command-password', $user->password))->toBeTrue();
});

test('the command requires seeded authorization data', function () {
    $this->artisan('app:create-super-admin', [
        '--name' => 'System Administrator',
        '--email' => 'admin@example.test',
        '--username' => 'system.admin',
        '--password' => 'secure-command-password',
    ])->assertFailed();

    expect(User::query()->count())->toBe(0);
});

test('the command refuses to overwrite an existing account', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $existing = User::factory()->create(['email' => 'admin@example.test']);

    $this->artisan('app:create-super-admin', [
        '--name' => 'Replacement Administrator',
        '--email' => 'ADMIN@EXAMPLE.TEST',
        '--username' => 'replacement.admin',
        '--password' => 'secure-command-password',
    ])->assertFailed();

    expect(User::query()->count())->toBe(1)
        ->and($existing->refresh()->name)->not->toBe('Replacement Administrator');
});
