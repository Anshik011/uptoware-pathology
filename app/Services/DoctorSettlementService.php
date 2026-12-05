<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DoctorSettlementService
{
    /**
     * Compute monthly doctor commission settlement rows for a given YYYY-MM month.
     */
    public static function calculate(string $month, ?int $branchId = null): Collection
    {
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $doctors = Doctor::orderBy('name')->get();

        $invoicesByDoctor = Invoice::query()
            ->whereNotNull('doctor_id')
            ->whereBetween('created_at', [$start, $end])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get()
            ->groupBy('doctor_id');

        return $doctors->map(function (Doctor $doctor) use ($invoicesByDoctor) {
            $invoices = $invoicesByDoctor->get($doctor->id, collect());
            $grossBilled = (float) $invoices->sum('net_amount');
            $paidAmount = (float) $invoices->sum('paid_amount');
            $rate = (float) $doctor->commission_percent;
            $commission = round($grossBilled * ($rate / 100), 2);

            return [
                'doctor' => $doctor,
                'invoice_count' => $invoices->count(),
                'gross_billed' => $grossBilled,
                'paid_amount' => $paidAmount,
                'commission_percent' => $rate,
                'commission_amount' => $commission,
            ];
        })->filter(fn ($row) => $row['invoice_count'] > 0 || $row['commission_percent'] > 0)->values();
    }

    /**
     * Build CSV content for monthly doctor commission settlement.
     */
    public static function toCsv(string $month, Collection $rows): string
    {
        $csv = "Settlement Month,Doctor Code,Doctor Name,Specialization,Hospital/Clinic,Phone,Referred Invoices,Gross Billed (INR),Collected (INR),Commission %,Net Commission Payable (INR)\n";
        foreach ($rows as $row) {
            $d = $row['doctor'];
            $csv .= implode(',', [
                $month,
                '"' . $d->code . '"',
                '"' . str_replace('"', '""', $d->name) . '"',
                '"' . str_replace('"', '""', $d->specialization) . '"',
                '"' . str_replace('"', '""', (string) ($d->hospital_clinic ?? '')) . '"',
                '"' . $d->phone . '"',
                $row['invoice_count'],
                number_format($row['gross_billed'], 2, '.', ''),
                number_format($row['paid_amount'], 2, '.', ''),
                number_format($row['commission_percent'], 2, '.', ''),
                number_format($row['commission_amount'], 2, '.', ''),
            ]) . "\n";
        }

        return $csv;
    }
}
