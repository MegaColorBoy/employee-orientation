<?php

namespace App\Support\Oidc;

use UnexpectedValueException;

final readonly class OidcIdentity
{
    /** @param list<string> $groups */
    public function __construct(
        public string $issuer,
        public string $subject,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
        public ?string $username,
        public array $groups,
    ) {
        if ($issuer === '' || $subject === '') {
            throw new UnexpectedValueException('OIDC identity is missing a stable identifier.');
        }
    }

    /** @param array<string, mixed> $claims */
    public static function fromClaims(string $issuer, array $claims): self
    {
        $mapping = config('authentication.oidc.claims');

        if (! is_array($mapping)) {
            throw new UnexpectedValueException('OIDC claim mapping is invalid.');
        }

        $subject = self::optionalString($claims, $mapping['subject'] ?? null);
        $email = self::optionalString($claims, $mapping['email'] ?? null);
        $emailVerified = self::optionalBool($claims, $mapping['email_verified'] ?? null);
        $groups = self::optionalStringList($claims, $mapping['groups'] ?? null);

        return new self(
            $issuer,
            $subject ?? '',
            $email,
            $emailVerified ?? false,
            self::optionalString($claims, $mapping['name'] ?? null),
            self::optionalString($claims, $mapping['username'] ?? null),
            $groups,
        );
    }

    /** @param array<string, mixed> $claims */
    private static function optionalString(array $claims, mixed $key): ?string
    {
        if (! is_string($key) || $key === '' || ! array_key_exists($key, $claims)) {
            return null;
        }

        if (! is_string($claims[$key])) {
            throw new UnexpectedValueException("OIDC claim {$key} must be a string.");
        }

        $value = trim($claims[$key]);

        return $value === '' ? null : $value;
    }

    /** @param array<string, mixed> $claims */
    private static function optionalBool(array $claims, mixed $key): ?bool
    {
        if (! is_string($key) || $key === '' || ! array_key_exists($key, $claims)) {
            return null;
        }

        if (! is_bool($claims[$key])) {
            throw new UnexpectedValueException("OIDC claim {$key} must be a boolean.");
        }

        return $claims[$key];
    }

    /** @param array<string, mixed> $claims
     * @return list<string>
     */
    private static function optionalStringList(array $claims, mixed $key): array
    {
        if (! is_string($key) || $key === '' || ! array_key_exists($key, $claims)) {
            return [];
        }

        if (! is_array($claims[$key])) {
            throw new UnexpectedValueException("OIDC claim {$key} must be an array.");
        }

        foreach ($claims[$key] as $group) {
            if (! is_string($group)) {
                throw new UnexpectedValueException("OIDC claim {$key} must contain only strings.");
            }
        }

        return array_values(array_unique($claims[$key]));
    }
}
