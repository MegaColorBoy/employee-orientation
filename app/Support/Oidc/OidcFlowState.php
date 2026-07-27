<?php

namespace App\Support\Oidc;

use InvalidArgumentException;

final readonly class OidcFlowState
{
    public function __construct(
        public string $state,
        public string $nonce,
        public string $codeVerifier,
    ) {
        if ($state === '' || $nonce === '' || strlen($codeVerifier) < 43) {
            throw new InvalidArgumentException('Incomplete OIDC flow state.');
        }
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self(
            is_string($values['state'] ?? null) ? $values['state'] : '',
            is_string($values['nonce'] ?? null) ? $values['nonce'] : '',
            is_string($values['code_verifier'] ?? null) ? $values['code_verifier'] : '',
        );
    }

    /** @return array{state: string, nonce: string, code_verifier: string} */
    public function toArray(): array
    {
        return [
            'state' => $this->state,
            'nonce' => $this->nonce,
            'code_verifier' => $this->codeVerifier,
        ];
    }
}
