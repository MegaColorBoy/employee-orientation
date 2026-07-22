<?php

namespace App\Console\Commands;

use Filament\Actions\Exports\Models\Export;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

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
        $failures = 0;

        Export::query()
            ->where('created_at', '<', now()->subDays($days))
            ->orderBy('id')
            ->chunkById(100, function ($exports) use (&$count, &$failures): void {
                foreach ($exports as $export) {
                    $disk = $export->getFileDisk();
                    $directory = $export->getFileDirectory();

                    if ($disk->directoryExists($directory) && ! $disk->deleteDirectory($directory)) {
                        $failures++;
                        Log::error('Expired export directory could not be deleted', ['export_id' => $export->getKey()]);

                        continue;
                    }

                    $export->delete();
                    $count++;
                }
            });

        Log::info('Expired application exports pruned', [
            'count' => $count,
            'retention_days' => $days,
        ]);
        $this->info("Pruned {$count} expired export(s).");

        if ($failures > 0) {
            $this->error("Failed to prune {$failures} export(s); metadata was retained for retry.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
