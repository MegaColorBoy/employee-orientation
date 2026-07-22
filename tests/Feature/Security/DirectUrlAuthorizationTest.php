<?php

use App\Enums\UserRoleName;
use App\Models\DeliveryMethod;
use App\Models\Department;
use App\Models\OrientationProgramme;
use App\Models\OrientationSession;
use App\Models\SessionDuration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('representatives cannot bypass administrator resource authorization with direct urls', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $representative = User::factory()->create(['department_id' => Department::factory()]);
    $representative->assignRole(UserRoleName::DepartmentRepresentative->value);
    $targetUser = User::factory()->create();
    $department = Department::factory()->create();
    $duration = SessionDuration::factory()->create();
    $method = DeliveryMethod::factory()->create();
    $programme = OrientationProgramme::factory()->create();
    $session = OrientationSession::factory()->create();
    $this->actingAs($representative);

    $urls = [
        '/admin/users/create',
        "/admin/users/{$targetUser->id}",
        "/admin/users/{$targetUser->id}/edit",
        '/admin/departments/create',
        "/admin/departments/{$department->id}/edit",
        '/admin/session-durations/create',
        "/admin/session-durations/{$duration->id}/edit",
        '/admin/delivery-methods/create',
        "/admin/delivery-methods/{$method->id}/edit",
        '/admin/orientation-programmes/create',
        "/admin/orientation-programmes/{$programme->id}/edit",
        "/admin/orientation-sessions/{$session->id}",
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertForbidden();
    }
});

test('guests are redirected before protected records are disclosed', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $user = User::factory()->create();
    $session = OrientationSession::factory()->create();

    $this->get("/admin/users/{$user->id}")->assertRedirect('/admin/login');
    $this->get("/admin/orientation-sessions/{$session->id}")->assertRedirect('/admin/login');
    $this->get('/orientation')->assertRedirect('/login');
});
