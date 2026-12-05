<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tube Label — {{ $sample->sample_id_code }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            @page { size: 50mm 25mm; margin: 1.5mm; }
            body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .label-sheet {
                box-shadow: none !important;
                border: none !important;
                width: 47mm !important;
                height: 22mm !important;
                padding: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex flex-col items-center justify-center p-6">
    <div class="no-print mb-5 flex items-center gap-3">
        <a href="{{ route('samples.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← Back to Samples
        </a>
        <button onclick="window.print()" class="px-5 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
            Print Tube Barcode Label (50mm × 25mm)
        </button>
    </div>

    <div class="label-sheet bg-white border border-slate-300 rounded-lg shadow-sm p-3 w-[320px]">
        <div class="flex items-center justify-between text-[10px] font-bold leading-tight mb-1">
            <span class="truncate max-w-[70%]">{{ $sample->patient->name }}</span>
            <span class="font-mono">{{ $sample->patient->age }}Y/{{ substr($sample->patient->gender, 0, 1) }}</span>
        </div>

        <div class="flex items-center justify-between text-[9px] text-slate-600 font-mono mb-1">
            <span>{{ $sample->patient->uhid }}</span>
            <span>{{ $sample->sample_id_code }}</span>
            @if($sample->is_stat)
                <span class="px-1 bg-slate-900 text-white font-bold rounded-xs">STAT</span>
            @endif
        </div>

        <div class="my-1">
            {!! $barcodeSvg !!}
        </div>

        <div class="flex items-center justify-between text-[9px] font-mono font-bold text-slate-800 mt-0.5">
            <span>{{ $sample->barcode_value }}</span>
            <span class="truncate max-w-[58%] text-right">{{ $sample->container_type }}</span>
        </div>

        <div class="flex items-center justify-between text-[8px] text-slate-500 mt-0.5 border-t border-slate-200 pt-0.5">
            <span class="truncate max-w-[55%]">{{ $sample->labOrders->pluck('test.code')->filter()->implode(', ') ?: $sample->sample_type }}</span>
            <span>{{ optional($sample->collected_at)->format('d/m H:i') }}</span>
        </div>
    </div>
</body>
</html>
