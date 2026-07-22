<?php

use App\Enums\UserRoleName;
use App\Filament\Admin\Resources\DeliveryMethods\DeliveryMethodResource;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\OrientationProgrammes\OrientationProgrammeResource;
use App\Filament\Admin\Resources\SessionDurations\SessionDurationResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the Filament login exposes a csrf protected language switch', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee(__('admin.locale.switch'))
        ->assertSee('action="'.route('locale.update', 'ar').'"', false)
        ->assertSee('name="_token"', false);

    $this->from('/admin/login')
        ->post(route('locale.update', 'ar'))
        ->assertRedirect('/admin/login')
        ->assertSessionHas('locale', 'ar');
});

test('the authenticated Filament panel exposes the Arabic language switch', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(UserRoleName::ProgrammeAdmin->value);

    $this->actingAs($administrator)
        ->withSession(['locale' => 'ar'])
        ->get('/admin')
        ->assertOk()
        ->assertSee(__('admin.locale.switch', locale: 'ar'))
        ->assertSee('action="'.route('locale.update', 'en').'"', false)
        ->assertSee('dir="ltr"', false);
});

test('custom resource labels are translated in English and Arabic', function () {
    $resources = [
        DepartmentResource::class => 'departments',
        DeliveryMethodResource::class => 'delivery_methods',
        SessionDurationResource::class => 'session_durations',
        OrientationProgrammeResource::class => 'programmes',
        UserResource::class => 'users',
    ];

    foreach (['en', 'ar'] as $locale) {
        app()->setLocale($locale);

        foreach ($resources as $resource => $key) {
            expect($resource::getModelLabel())->toBe(__("admin.resources.{$key}.singular"))
                ->and($resource::getNavigationLabel())->toBe(__("admin.resources.{$key}.plural"));
        }
    }
});
