<?php

namespace App\Enums;

enum ProgrammeStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ar' => match ($this) {
                self::Draft => 'مسودة',
                self::Open => 'مفتوح',
                self::Closed => 'مغلق',
                self::Archived => 'مؤرشف',
            },
            default => match ($this) {
                self::Draft => 'Draft',
                self::Open => 'Open',
                self::Closed => 'Closed',
                self::Archived => 'Archived',
            },
        };
    }
}
