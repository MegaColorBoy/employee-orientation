<?php

namespace App\Models\Concerns;

trait HasLocalizedTitle
{
    public function localizedTitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $primary = $this->getAttribute($locale === 'ar' ? 'title_ar' : 'title_en');
        $fallback = $this->getAttribute($locale === 'ar' ? 'title_en' : 'title_ar');

        return (string) ($primary ?: $fallback ?: $this->getKey() ?: '');
    }
}
