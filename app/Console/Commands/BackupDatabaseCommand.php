<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'pathology:backup-db';
    protected $description = 'Create compressed database backup and push to off-server target if configured';

    public function handle(): int
    {
        $record = DatabaseBackupService::run('Scheduled Daily Backup');
        $this->info("Backup created: {$record->filename} ({$record->size_bytes} bytes) | Status: {$record->offserver_status}");

        return self::SUCCESS;
    }
}
