<?php

namespace App\Actions\Orientation;

class NormalizeOrientationTopics
{
    public function handle(?string $topics): ?string
    {
        if ($topics === null) {
            return null;
        }

        $lines = preg_split('/\R/u', $topics) ?: [];
        $normalized = collect($lines)
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '')
            ->implode("\n");

        return $normalized === '' ? null : $normalized;
    }
}
