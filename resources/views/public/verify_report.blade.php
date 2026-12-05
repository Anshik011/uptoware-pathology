<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Verification — Uptoware Pathology LIS</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased py-10 px-4">
<div class="max-w-2xl mx-auto">
    <div class="text-center mb-6">
        <img src="{{ asset('images/uptoware-logo.png') }}" alt="Uptoware" class="h-10 w-auto mx-auto mb-2">
        <h1 class="text-lg font-bold text-slate-900">Diagnostic Report Authenticity Verification</h1>
        <p class="text-xs text-slate-500">NABL ISO 15189:2022 Accredited · Public QR Verification Portal</p>
    </div>

    <!-- Lookup Form -->
    <form method="GET" action="{{ route('reports.verify.lookup') }}" class="bg-white rounded-xl border border-slate-200 p-4 mb-6 flex gap-2 shadow-2xs">
        <input type="text" name="code" value="{{ $code ?? '' }}" placeholder="Enter QR Code (e.g. QR-PL-123456) or Report No (RPT-2026-0001)"
               class="flex-1 px-3.5 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:border-teal-500">
        <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg cursor-pointer">
            Verify Report
        </button>
    </form>

    @if($code)
        @if($report)
            <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-emerald-50 border-b border-emerald-200 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Verification Status</div>
                        <div class="text-lg font-bold text-emerald-900">✓ Authentic Verified Report</div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-emerald-600 text-white text-xs font-bold">
                        {{ $report->is_locked ? 'Digitally Signed & Locked' : $report->status }}
                    </span>
                </div>

                <div class="p-6 space-y-4 text-sm">
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs">
                        <div class="space-y-1">
                            <div><span class="text-slate-500">Report No:</span> <strong class="font-mono text-slate-900">{{ $report->report_no }}</strong></div>
                            <div><span class="text-slate-500">Verification Code:</span> <strong class="font-mono text-teal-700">{{ $report->verification_code }}</strong></div>
                            <div><span class="text-slate-500">Patient Name:</span> <strong class="text-slate-900">{{ $report->patient->name }}</strong></div>
                            <div><span class="text-slate-500">UHID:</span> <strong class="font-mono">{{ $report->patient->uhid }}</strong></div>
                        </div>
                        <div class="space-y-1">
                            <div><span class="text-slate-500">Investigation:</span> <strong class="text-slate-900">{{ $report->labOrder->test->name ?? '-' }}</strong></div>
                            <div><span class="text-slate-500">Department:</span> <strong>{{ $report->labOrder->department->name ?? '-' }}</strong></div>
                            <div><span class="text-slate-500">Sample ID:</span> <strong class="font-mono">{{ $report->labOrder->sample->sample_id_code ?? '-' }}</strong></div>
                            <div><span class="text-slate-500">Branch:</span> <strong>{{ $report->labOrder->branch->name ?? 'Central Reference Lab' }}</strong></div>
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="text-slate-500">Digitally Approved & Signed By</div>
                            <div class="font-bold text-slate-900">{{ $report->approved_by ?? 'Dr. Ananya Sharma' }}</div>
                            <div class="text-slate-500">{{ optional($report->approved_at)->format('d M Y, h:i A') }}</div>
                        </div>
                        @if($report->signature_hash)
                            <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 font-mono text-[11px] text-slate-600">
                                Digital Hash: {{ substr($report->signature_hash, 0, 20) }}…
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-rose-200 p-6 text-center shadow-sm">
                <div class="text-base font-bold text-rose-700 mb-1">Report Not Found</div>
                <p class="text-xs text-slate-600">No verified diagnostic report matches code <span class="font-mono font-bold">{{ $code }}</span>. Please check the QR code or report number.</p>
            </div>
        @endif
    @endif
</div>
</body>
</html>
