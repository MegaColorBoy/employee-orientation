<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\LogRecord;
use Throwable;

class RedactSensitiveData
{
    private const REDACTED = '[REDACTED]';

    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'authorization',
        'authorization_code',
        'client_secret',
        'code',
        'cookie',
        'credential',
        'current_password',
        'id_token',
        'password',
        'password_confirmation',
        'refresh_token',
        'secret',
        'session_cookie',
        'set_cookie',
        'token',
        'access_token',
    ];

    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(fn (LogRecord $record): LogRecord => $record->with(
            message: $this->redactValue($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        ));
    }

    /** @param array<mixed> $values
     * @return array<mixed>
     */
    private function redactArray(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $values[$key] = self::REDACTED;

                continue;
            }

            $values[$key] = $this->redactValue($value);
        }

        return $values;
    }

    private function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redactArray($value);
        }

        if ($value instanceof Throwable) {
            return [
                'class' => $value::class,
                'message' => $this->redactValue($value->getMessage()),
                'file' => $value->getFile(),
                'line' => $value->getLine(),
                'trace' => array_map(
                    fn (array $frame): array => array_intersect_key($frame, array_flip(['file', 'line', 'class', 'type', 'function'])),
                    $value->getTrace(),
                ),
                'previous' => $value->getPrevious() ? $this->redactValue($value->getPrevious()) : null,
            ];
        }

        if (! is_string($value)) {
            return $value;
        }

        $value = preg_replace('/\bBearer\s+[^\s,;]+/i', 'Bearer '.self::REDACTED, $value) ?? $value;

        return preg_replace(
            '/\b(password|token|secret|authorization_code|access_token|id_token|refresh_token|client_secret)=([^&\s]+)/i',
            '$1='.self::REDACTED,
            $value,
        ) ?? $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace('-', '_', $key));

        return in_array($normalized, self::SENSITIVE_KEYS, true)
            || str_ends_with($normalized, '_password')
            || str_ends_with($normalized, '_token')
            || str_ends_with($normalized, '_secret');
    }
}
