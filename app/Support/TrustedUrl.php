<?php

namespace App\Support;

class TrustedUrl
{
    public function to(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /** @param array<string, mixed> $parameters */
    public function route(string $name, array $parameters = []): string
    {
        $path = route($name, $parameters, false);

        return $this->to($path);
    }
}
