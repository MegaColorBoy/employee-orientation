<?php

namespace App\Support;

use Illuminate\Database\QueryException;

class DatabaseException
{
    public static function isUniqueViolation(QueryException $exception, string $identifier): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $isUniqueViolation = $state === '23505'
            || ($state === '23000' && in_array($driverCode, [19, 1062], true));

        return $isUniqueViolation
            && str_contains(strtolower($exception->getMessage()), strtolower($identifier));
    }
}
