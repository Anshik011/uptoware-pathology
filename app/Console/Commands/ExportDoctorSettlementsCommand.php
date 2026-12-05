<?php

namespace App\Console\Commands;

use App\Services\DoctorSettlementService;
use App\Services\LabAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExportDoctorSettlementsCommand extends Command
{
    protected $signature = 'pathology:export-doctor-settlements {--month= : Month in YYYY-MM format (defaults to previous month)}';
    protected $description = 'Generate monthly doctor commission settlement CSV export';

    public function handle(): int
    {
        $month = $this->option('month') ?: now()->subMonth()->format('Y-m');
        $rows = DoctorSettlementService::calculate($month);
        $csv = DoctorSettlementService::toCsv($month, $rows);
        $path = "settlements/uptoware-doctor-settlements-{$month}.csv";
        Storage::disk('local')->put($path, $csv);

        LabAudit::log('Exported Doctor Settlements', 'Doctor Management', "SETTLE-{$month}", "Automated monthly export ({$rows->count()} doctors).");
        $this->info("Exported {$rows->count()} doctor settlement rows to storage/app/{$path}");

        return self::SUCCESS;
    }
}
