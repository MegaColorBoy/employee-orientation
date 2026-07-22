<?php

use Illuminate\Console\Scheduling\Schedule;

test('export and activity cleanup are registered at their intended cadence', function () {
    $events = collect(app(Schedule::class)->events());
    $exportCleanup = $events->first(
        fn ($event): bool => str_contains((string) $event->command, 'orientation-exports:prune'),
    );
    $activityCleanup = $events->first(
        fn ($event): bool => str_contains((string) $event->command, 'activitylog:clean --days=365'),
    );

    expect($exportCleanup)->not->toBeNull()
        ->and($exportCleanup->expression)->toBe('0 2 * * *')
        ->and($exportCleanup->withoutOverlapping)->toBeTrue()
        ->and($activityCleanup)->not->toBeNull()
        ->and($activityCleanup->expression)->toBe('0 0 * * 0')
        ->and($activityCleanup->withoutOverlapping)->toBeTrue();
});
