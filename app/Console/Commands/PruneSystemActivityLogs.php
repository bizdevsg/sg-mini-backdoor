<?php

namespace App\Console\Commands;

use App\Support\SystemActivityLogStore;
use Illuminate\Console\Command;

class PruneSystemActivityLogs extends Command
{
    protected $signature = 'system-logs:prune {--days= : Hapus file log yang lebih tua dari N hari (default: config logging.activity_retention_days)}';

    protected $description = 'Hapus file System Logs (login, API, data) yang lebih tua dari batas retensi.';

    public function handle(SystemActivityLogStore $store): int
    {
        $days = (int) ($this->option('days') ?: config('logging.activity_retention_days', 90));

        if ($days < 1) {
            $this->components->error('Retensi harus minimal 1 hari.');

            return self::FAILURE;
        }

        $deleted = $store->prune($days);

        $this->components->info("File System Logs lebih tua dari {$days} hari dihapus: {$deleted} file.");

        return self::SUCCESS;
    }
}
