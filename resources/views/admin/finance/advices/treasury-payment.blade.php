@php
    use App\Support\Format;
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : '';
    $officeName = $profile?->office_name_gujarati ?: ($profile?->office_name ?: 'સામાજિક વનીકરણ વિભાગ');
    $designation = $profile?->officer_designation_gujarati ?: 'નાયબ વન સંરક્ષક';
@endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - advice {{ $adviceNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 landscape; margin: 10mm 8mm 12mm 8mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 8.25pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.25; }
        .sheet { width: 281mm; margin: 6mm auto; background: #fff; padding: 6mm; box-sizing: border-box; }
        h1 { font-size: 11pt; font-weight: 700; text-align: center; margin: 0; }
        .meta { text-align: center; margin: 2px 0 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; overflow-wrap: anywhere; vertical-align: middle; }
        th { background: #e8eef5; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .sub td { background: #f3f6fa; font-weight: 700; }
        .grand td { background: #dce6f1; font-weight: 700; border-top: 1.5pt solid #000; }
        .sign { margin-top: 14mm; text-align: right; padding-right: 8mm; white-space: pre-line; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">
    @include('partials.pdf-link')
    <button onclick="window.print()">Print / Save as PDF</button>
    <a href="{{ route('division.advices.show', $adviceNo) }}">&larr; Advice {{ $adviceNo }}</a> &nbsp;
    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a> &middot; <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a> &nbsp;
    <a href="{{ request()->fullUrlWithQuery(['by' => $byRange ? null : 'range']) }}">{{ $byRange ? 'Show in advice order' : 'Group by range' }}</a>
</div>
<div class="sheet">
    <h1>{{ $officeName }}</h1>
    <h1>{{ $title }}</h1>
    <div class="meta">Advice no. {{ $adviceNo }} &nbsp;|&nbsp; {{ $first->ifms_bill_type }} &nbsp;|&nbsp; Advice date {{ $d($first->advice_date) }} &nbsp;|&nbsp; Bill register no. {{ $first->bill_register_no }} &nbsp;|&nbsp; Financial year {{ $fy }}</div>
    <table>
        <colgroup><col style="width:3.5%"><col style="width:8%"><col style="width:8%"><col style="width:16%"><col style="width:8%"><col style="width:11%"><col style="width:8%"><col style="width:11%"><col style="width:8.5%"><col style="width:8%"><col style="width:8%"></colgroup>
        <thead><tr><th>Sr.</th><th>Range</th><th>Bill no.</th><th>Party name</th><th>PAN</th><th>Bank name</th><th>IFSC</th><th>Account no.</th><th>Payable total</th><th>Deductions</th><th>Net amount</th></tr></thead>
        <tbody>
            @foreach($rows as $r)
                @if($r['kind'] === 'subtotal')
                    <tr class="sub"><td colspan="8" style="text-align:right">{{ $r['label'] }}</td><td class="num">{{ Format::inr($r['payable']) }}</td><td class="num">{{ Format::inr($r['deduction']) }}</td><td class="num">{{ Format::inr($r['net']) }}</td></tr>
                @else
                    <tr><td class="num" style="text-align:center">{{ $r['sr'] }}</td><td>{{ $r['range'] }}</td><td>{{ $r['bill_no'] }}</td><td>{{ $r['party'] }}</td><td>{{ $r['pan'] }}</td><td>{{ $r['bank'] }}</td><td>{{ $r['ifsc'] }}</td><td>{{ $r['account'] }}</td><td class="num">{{ Format::inr($r['payable']) }}</td><td class="num">{{ Format::inr($r['deduction']) }}</td><td class="num">{{ Format::inr($r['net']) }}</td></tr>
                @endif
            @endforeach
            <tr class="grand"><td colspan="8" style="text-align:right">Grand Total</td><td class="num">{{ Format::inr($totals['payable']) }}</td><td class="num">{{ Format::inr($totals['deduction']) }}</td><td class="num">{{ Format::inr($totals['net']) }}</td></tr>
        </tbody>
    </table>
    <div class="sign">{{ $settings->dcf_stamp_text ?: $designation."\n".$officeName }}</div>
</div>
</body>
</html>
