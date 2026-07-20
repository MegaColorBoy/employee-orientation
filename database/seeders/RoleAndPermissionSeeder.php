<?php

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\UserRoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(PermissionName::cases())
            ->mapWithKeys(fn (PermissionName $permission) => [
                $permission->value => Permission::findOrCreate($permission->value, 'web'),
            ]);

        Role::findOrCreate(UserRoleName::SuperAdmin->value, 'web')
            ->syncPermissions($permissions->values());

        Role::findOrCreate(UserRoleName::ProgrammeAdmin->value, 'web')
            ->syncPermissions($permissions->only([
                PermissionName::AccessAdminPanel->value,
                PermissionName::ManageUsers->value,
                PermissionName::ManageDepartments->value,
                PermissionName::ManageReferenceData->value,
                PermissionName::ManageProgrammes->value,
                PermissionName::ViewAllOrientationSessions->value,
                PermissionName::ReopenOrientationSessions->value,
                PermissionName::ExportOrientationSessions->value,
            ])->values());

        Role::findOrCreate(UserRoleName::DepartmentRepresentative->value, 'web')
            ->syncPermissions([
                $permissions->get(PermissionName::SubmitDepartmentOrientationSession->value),
            ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
