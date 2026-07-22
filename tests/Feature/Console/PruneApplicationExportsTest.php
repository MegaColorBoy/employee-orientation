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
    config(['exports.disks' => []]);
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
        ->expectsOutput('Failed to prune 1 export item(s); retained for retry.')
        ->assertFailed();

    expect($export->fresh())->not->toBeNull();
});

test('old orphaned export directories are pruned while recent and in-use directories are preserved', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $inUse = Export::query()->create([
        'file_disk' => 'local',
        'file_name' => 'in-use',
        'exporter' => OrientationSessionExporter::class,
        'total_rows' => 1,
        'user_id' => $user->id,
    ]);
    $disk = Storage::disk('local');
    $oldOrphan = 'filament_exports/999999';
    $recentOrphan = 'filament_exports/999998';
    $unknownDirectory = 'filament_exports/manual-backup';

    foreach ([$inUse->getFileDirectory(), $oldOrphan, $recentOrphan, $unknownDirectory] as $directory) {
        $disk->put($directory.'/data.csv', 'test');
    }

    foreach ([$inUse->getFileDirectory(), $oldOrphan, $unknownDirectory] as $directory) {
        touch($disk->path($directory.'/data.csv'), now()->subDays(31)->getTimestamp());
        touch($disk->path($directory), now()->subDays(31)->getTimestamp());
    }

    $this->artisan('orientation-exports:prune')
        ->expectsOutput('Pruned 0 expired export(s).')
        ->expectsOutput('Pruned 1 orphaned export directory(s).')
        ->assertSuccessful();

    $disk->assertMissing($oldOrphan);
    $disk->assertExists($recentOrphan.'/data.csv');
    $disk->assertExists($inUse->getFileDirectory().'/data.csv');
    $disk->assertExists($unknownDirectory.'/data.csv');
});

test('orphan metadata scan failures leave directories for retry and fail the command', function () {
    config(['exports.disks' => ['failing']]);
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('directoryExists')->with('filament_exports')->once()->andReturnTrue();
    $disk->shouldReceive('directories')->with('filament_exports')->once()->andReturn(['filament_exports/999999']);
    $disk->shouldReceive('lastModified')->with('filament_exports/999999')->once()->andReturn(now()->subDays(31)->getTimestamp());
    $disk->shouldReceive('allFiles')->with('filament_exports/999999')->once()->andReturn([]);
    $disk->shouldReceive('deleteDirectory')->with('filament_exports/999999')->once()->andReturnFalse();
    Storage::shouldReceive('disk')->with('failing')->andReturn($disk);

    $this->artisan('orientation-exports:prune')
        ->expectsOutput('Pruned 0 expired export(s).')
        ->expectsOutput('Pruned 0 orphaned export directory(s).')
        ->expectsOutput('Failed to prune 1 export item(s); retained for retry.')
        ->assertFailed();
});
