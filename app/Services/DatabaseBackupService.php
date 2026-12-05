<?php

namespace App\Services;

use App\Models\DbBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PDO;

class DatabaseBackupService
{
    /**
     * Create a gzipped SQL dump in pure PHP (works without mysqldump/exec) and optionally push off-server.
     */
    public static function run(?string $triggeredBy = null): DbBackup
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $timestamp = now()->format('Y-m-d_His');
        $filename = "uptoware-pathology-{$timestamp}.sql.gz";

        $sql = "-- Uptoware Pathology LIS Database Backup\n";
        $sql .= "-- Generated: " . now()->toIso8601String() . " | Driver: {$driver}\n\n";

        if ($driver === 'mysql') {
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";
                $sql .= self::dumpTableRows($pdo, $table, '`');
            }
            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        } else {
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($tables as $t) {
                $table = $t['name'];
                $sql .= "DROP TABLE IF EXISTS \"{$table}\";\n{$t['sql']};\n\n";
                $sql .= self::dumpTableRows($pdo, $table, '"');
            }
        }

        $gzData = gzencode($sql, 9);
        $relPath = "backups/{$filename}";
        Storage::disk('local')->put($relPath, $gzData);

        $sizeBytes = strlen($gzData);
        $checksum = hash('sha256', $gzData);

        // Attempt off-server upload if configured
        [$offserverDriver, $offserverStatus, $offserverTarget] = self::pushOffServer($filename, $gzData, $checksum);

        // Local retention: keep last 7 days
        self::pruneOldBackups(7);

        $record = DbBackup::create([
            'filename' => $filename,
            'size_bytes' => $sizeBytes,
            'driver' => $offserverDriver,
            'offserver_status' => $offserverStatus,
            'offserver_target' => $offserverTarget,
            'checksum_sha256' => $checksum,
            'created_by' => $triggeredBy ?? (auth()->user()?->name ?? 'System Scheduler'),
        ]);

        LabAudit::log(
            'Database Backup',
            'Compliance & Admin',
            $filename,
            "Size: " . round($sizeBytes / 1024, 1) . " KB | Off-server: {$offserverStatus}"
        );

        return $record;
    }

    private static function dumpTableRows(PDO $pdo, string $table, string $q): string
    {
        $stmt = $pdo->query("SELECT * FROM {$q}{$table}{$q}");
        $out = '';
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols = implode(', ', array_map(fn ($c) => "{$q}{$c}{$q}", array_keys($row)));
            $vals = implode(', ', array_map(function ($v) use ($pdo) {
                if ($v === null) {
                    return 'NULL';
                }
                return $pdo->quote((string) $v);
            }, array_values($row)));
            $out .= "INSERT INTO {$q}{$table}{$q} ({$cols}) VALUES ({$vals});\n";
        }
        return $out . "\n";
    }

    private static function pushOffServer(string $filename, string $gzData, string $checksum): array
    {
        $webhookUrl = env('BACKUP_WEBHOOK_URL');
        if (!empty($webhookUrl)) {
            try {
                $response = Http::timeout(30)
                    ->attach('backup', $gzData, $filename)
                    ->post($webhookUrl, ['checksum_sha256' => $checksum, 'app' => 'uptoware-pathology']);
                if ($response->successful()) {
                    return ['offserver_webhook', 'Uploaded', parse_url($webhookUrl, PHP_URL_HOST) ?: 'webhook'];
                }
                return ['offserver_webhook', 'Failed (HTTP ' . $response->status() . ')', parse_url($webhookUrl, PHP_URL_HOST)];
            } catch (\Throwable $e) {
                return ['offserver_webhook', 'Failed: ' . $e->getMessage(), parse_url($webhookUrl, PHP_URL_HOST)];
            }
        }

        if (!empty(env('AWS_BUCKET')) && !empty(env('AWS_ACCESS_KEY_ID'))) {
            try {
                Storage::disk('s3')->put("uptoware-pathology/backups/{$filename}", $gzData);
                return ['offserver_s3', 'Uploaded', env('AWS_BUCKET')];
            } catch (\Throwable $e) {
                return ['offserver_s3', 'Failed: ' . $e->getMessage(), env('AWS_BUCKET')];
            }
        }

        return ['local', 'Local Only (Set BACKUP_WEBHOOK_URL or AWS_BUCKET for off-server)', 'storage/app/backups'];
    }

    private static function pruneOldBackups(int $keepDays): void
    {
        $cutoff = now()->subDays($keepDays)->timestamp;
        foreach (Storage::disk('local')->files('backups') as $file) {
            if (Storage::disk('local')->lastModified($file) < $cutoff) {
                Storage::disk('local')->delete($file);
            }
        }
    }
}
