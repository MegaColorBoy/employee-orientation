<?php

namespace App\Console\Commands;

use Filament\Actions\Exports\Models\Export;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PruneApplicationExports extends Command
{
    protected $signature = 'orientation-exports:prune {--days= : Override the configured retention period}';

    protected $description = 'Delete expired private export files and their metadata';

    public function handle(): int
    {
        $option = $this->option('days');
        $days = (int) (($option === null || $option === '') ? config('exports.retention_days', 30) : $option);

        if ($days < 1) {
            $this->error('The export retention period must be at least one day.');

            return self::FAILURE;
        }

        $count = 0;
        $orphanCount = 0;
        $failures = 0;
        $cutoff = now()->subDays($days);

        Export::query()
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($exports) use (&$count, &$failures): void {
                foreach ($exports as $export) {
                    try {
                        $disk = $export->getFileDisk();
                        $directory = $export->getFileDirectory();

                        if ($disk->directoryExists($directory) && ! $disk->deleteDirectory($directory)) {
                            throw new \RuntimeException('The storage adapter rejected the directory deletion.');
                        }

                        $export->delete();
                        $count++;
                    } catch (Throwable $exception) {
                        $failures++;
                        Log::error('Expired export directory could not be deleted', [
                            'export_id' => $export->getKey(),
                            'exception' => $exception,
                        ]);
                    }
                }
            });

        /** @var list<string> $disks */
        $disks = config('exports.disks', ['local']);

        foreach ($disks as $diskName) {
            try {
                $disk = Storage::disk($diskName);

                if (! $disk->directoryExists('filament_exports')) {
                    continue;
                }

                foreach ($disk->directories('filament_exports') as $directory) {
                    $id = basename($directory);

                    // Unknown directory names are retained rather than risking unrelated data.
                    if (! ctype_digit($id) || Export::query()->whereKey((int) $id)->where('file_disk', $diskName)->exists()) {
                        continue;
                    }

                    try {
                        if ($this->lastModified($disk, $directory) >= $cutoff->getTimestamp()) {
                            continue;
                        }

                        if (! $disk->deleteDirectory($directory)) {
                            throw new \RuntimeException('The storage adapter rejected the directory deletion.');
                        }

                        $orphanCount++;
                    } catch (Throwable $exception) {
                        $failures++;
                        Log::error('Orphaned export directory could not be deleted', [
                            'disk' => $diskName,
                            'directory' => $directory,
                            'exception' => $exception,
                        ]);
                    }
                }
            } catch (Throwable $exception) {
                $failures++;
                Log::error('Export disk could not be scanned for orphaned directories', [
                    'disk' => $diskName,
                    'exception' => $exception,
                ]);
            }
        }

        Log::info('Expired application exports pruned', [
            'count' => $count,
            'orphan_count' => $orphanCount,
            'retention_days' => $days,
        ]);
        $this->info("Pruned {$count} expired export(s).");
        $this->info("Pruned {$orphanCount} orphaned export directory(s).");

        if ($failures > 0) {
            $this->error("Failed to prune {$failures} export item(s); retained for retry.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function lastModified(Filesystem $disk, string $directory): int
    {
        $timestamps = [$disk->lastModified($directory)];

        foreach ($disk->allFiles($directory) as $file) {
            $timestamps[] = $disk->lastModified($file);
        }

        return max($timestamps);
    }
}
