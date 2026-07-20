<?php

namespace App\Enums;

enum OrientationSessionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ar' => match ($this) {
                self::Draft => 'مسودة',
                self::Submitted => 'مقدم',
            },
            default => match ($this) {
                self::Draft => 'Draft',
                self::Submitted => 'Submitted',
            },
        };
    }
}
