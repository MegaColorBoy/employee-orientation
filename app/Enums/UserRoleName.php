<?php

namespace App\Enums;

enum UserRoleName: string
{
    case SuperAdmin = 'super_admin';
    case ProgrammeAdmin = 'programme_admin';
    case DepartmentRepresentative = 'department_representative';

    public function label(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ar' => match ($this) {
                self::SuperAdmin => 'مدير النظام',
                self::ProgrammeAdmin => 'مدير البرنامج',
                self::DepartmentRepresentative => 'ممثل الإدارة',
            },
            default => match ($this) {
                self::SuperAdmin => 'Super administrator',
                self::ProgrammeAdmin => 'Programme administrator',
                self::DepartmentRepresentative => 'Department representative',
            },
        };
    }
}
