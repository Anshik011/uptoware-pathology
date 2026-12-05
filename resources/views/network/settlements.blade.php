@extends('layouts.app')
@section('title', 'Doctor Commission Monthly Settlement')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
            <a href="{{ route('network.doctors') }}" class="hover:text-teal-700 font-semibold">← Doctors & Referrers</a>
            <span>/</span>
            <span>Monthly Commission Settlement</span>
        </div>
        <h1 class="text-2xl font-bold text-slate-900">Doctor Commission Monthly Settlement</h1>
        <p class="text-sm text-slate-500">Automated monthly referral billing & commission payout breakdown.</p>
    </div>

    <div class="flex items-center gap-2">
        <form method="GET" action="{{ route('network.doctors.settlements') }}" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $month }}" class="px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white font-semibold">
            <button type="submit" class="px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">Load</button>
        </form>
        <a href="{{ route('network.doctors.settlements.export', ['month' => $month]) }}"
           class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs">
            Export Settlement CSV
        </a>
    </div>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Settlement Period</div>
        <div class="text-xl font-bold text-slate-900 mt-1">{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Gross Referred Billing</div>
        <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">₹{{ number_format($totalGross, 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total Commission Payable</div>
        <div class="text-xl font-bold text-teal-700 mt-1 tabular-nums">₹{{ number_format($totalCommission, 2) }}</div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs font-semibold text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Doctor</th>
                <th class="px-4 py-3">Hospital / Clinic</th>
                <th class="px-4 py-3 text-right">Invoices</th>
                <th class="px-4 py-3 text-right">Gross Billed</th>
                <th class="px-4 py-3 text-right">Commission %</th>
                <th class="px-4 py-3 text-right">Net Payable</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($rows as $row)
                <tr class="hover:bg-slate-50/70">
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-900">{{ $row['doctor']->name }}</div>
                        <div class="text-xs text-slate-500">{{ $row['doctor']->code }} · {{ $row['doctor']->specialization }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $row['doctor']->hospital_clinic ?? '-' }}<br>{{ $row['doctor']->phone }}</td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $row['invoice_count'] }}</td>
                    <td class="px-4 py-3 text-right font-semibold tabular-nums">₹{{ number_format($row['gross_billed'], 2) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['commission_percent'], 1) }}%</td>
                    <td class="px-4 py-3 text-right font-bold text-teal-700 tabular-nums">₹{{ number_format($row['commission_amount'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500">No referred invoices or commission rules found for {{ $month }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
