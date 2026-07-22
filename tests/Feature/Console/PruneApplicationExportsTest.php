<?php

use App\Filament\Admin\Resources\OrientationSessions\Exports\OrientationSessionExporter;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('expired private exports and metadata are pruned', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $expired = Export::query()->create([
        'file_disk' => 'local',
        'file_name' => 'expired',
        'exporter' => OrientationSessionExporter::class,
        'total_rows' => 1,
        'user_id' => $user->id,
        'created_at' => now()->subDays(31),
        'updated_at' => now()->subDays(31),
    ]);
    $current = Export::query()->create([
        'file_disk' => 'local',
        'file_name' => 'current',
        'exporter' => OrientationSessionExporter::class,
        'total_rows' => 1,
        'user_id' => $user->id,
    ]);
    Storage::disk('local')->put($expired->getFileDirectory().'/expired.csv', 'expired');
    Storage::disk('local')->put($current->getFileDirectory().'/current.csv', 'current');

    $this->artisan('orientation-exports:prune')
        ->expectsOutput('Pruned 1 expired export(s).')
        ->assertSuccessful();

    expect($expired->fresh())->toBeNull()
        ->and($current->fresh())->not->toBeNull();
    Storage::disk('local')->assertMissing($expired->getFileDirectory());
    Storage::disk('local')->assertExists($current->getFileDirectory().'/current.csv');
});

test('export pruning rejects invalid retention periods', function () {
    $this->artisan('orientation-exports:prune', ['--days' => 0])
        ->expectsOutput('The export retention period must be at least one day.')
        ->assertFailed();
});

test('export metadata is retained when private file deletion fails', function () {
    $user = User::factory()->create();
    $export = Export::query()->create([
        'file_disk' => 'failing',
        'file_name' => 'retained',
        'exporter' => OrientationSessionExporter::class,
        'total_rows' => 1,
        'user_id' => $user->id,
        'created_at' => now()->subDays(31),
        'updated_at' => now()->subDays(31),
    ]);
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('directoryExists')->once()->andReturnTrue();
    $disk->shouldReceive('deleteDirectory')->once()->andReturnFalse();
    Storage::shouldReceive('disk')->with('failing')->andReturn($disk);

    $this->artisan('orientation-exports:prune')
        ->expectsOutput('Pruned 0 expired export(s).')
        ->expectsOutput('Failed to prune 1 export(s); metadata was retained for retry.')
        ->assertFailed();

    expect($export->fresh())->not->toBeNull();
});
