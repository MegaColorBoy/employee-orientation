<?php

use App\Logging\RedactSensitiveData;
use Illuminate\Log\Logger as IlluminateLogger;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

test('sensitive values are recursively removed from log records', function () {
    $stream = fopen('php://memory', 'w+');
    expect($stream)->toBeResource();

    $monolog = new Logger('security-test');
    $monolog->pushHandler(new StreamHandler($stream, Level::Debug));
    $logger = new IlluminateLogger($monolog);
    (new RedactSensitiveData)($logger);

    $logger->error(
        'OIDC failed token=message-token with Bearer bearer-token',
        [
            'password' => 'context-password',
            'nested' => [
                'client_secret' => 'client-secret',
                'access-token' => 'access-token-value',
                'safe_id' => 42,
            ],
        ],
    );
    $logger->error('Unexpected failure', [
        'exception' => new RuntimeException('Reset failed token=exception-token'),
    ]);

    rewind($stream);
    $output = stream_get_contents($stream);

    expect($output)
        ->toBeString()
        ->toContain('[REDACTED]')
        ->toContain('safe_id')
        ->toContain('42')
        ->not->toContain('message-token')
        ->not->toContain('bearer-token')
        ->not->toContain('context-password')
        ->not->toContain('client-secret')
        ->not->toContain('access-token-value')
        ->not->toContain('exception-token');
});
