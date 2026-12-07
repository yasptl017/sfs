@php use App\Support\Format; @endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail posting - advice {{ $adviceNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 landscape; margin: 10mm 10mm 12mm 10mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 8pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.25; }
        .sheet { width: 277mm; margin: 6mm auto; background: #fff; padding: 6mm; box-sizing: border-box; }
        h1 { font-size: 11pt; font-weight: 700; text-align: center; margin: 0; }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2px 8mm; margin: 6px 0 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; overflow-wrap: anywhere; vertical-align: middle; }
        th { background: #e8eef5; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .sub td { background: #f3f6fa; font-weight: 700; }
        .grand td { background: #dce6f1; font-weight: 700; border-top: 1.5pt solid #000; }
        .foot { margin-top: 14mm; text-align: right; white-space: pre-line; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a> <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a> <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ route('division.advices.show', $adviceNo) }}">&larr; Advice {{ $adviceNo }}</a></div>
<div class="sheet">
    <h1>{{ $officeName }}</h1>
    <h1>Detail posting - Advice {{ $adviceNo }} ({{ $fy }})</h1>
    <div class="meta">@foreach($header as $k => $v)<div><strong>{{ $k }}:</strong> {{ $v }}</div>@endforeach</div>
    <p style="margin:4px 0 2px;font-weight:700">Head-wise posting</p>
    <table style="margin-bottom:8px">
        <thead><tr><th>Sr. No.</th><th>Scheme</th><th>Object Class</th><th>Demand No.</th><th>Major Head</th><th>Sub Major Head</th><th>Minor Head</th><th>Sub Minor Head</th><th>Detail Head</th><th>Object Head</th><th>Payable Total Amount</th></tr></thead>
        <tbody>
            @foreach($headRows as $i => $h)
                <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $h['scheme'] }}</td><td>{{ $h['class'] }}</td>
                    @if($h['p'])<td class="num">{{ (int) $h['p']['demand'] }}</td><td class="num">{{ $h['p']['major'] }}</td><td class="num">{{ (int) $h['p']['sub_major'] }}</td><td class="num">{{ (int) $h['p']['minor'] }}</td><td class="num">{{ (int) $h['p']['sub_minor'] }}</td><td class="num">{{ (int) $h['p']['detail'] }}</td><td class="num">{{ $h['p']['object'] }}</td>
                    @else<td colspan="7" style="text-align:center;color:#92400e">head not in the Form 53 scheme table</td>@endif
                    <td class="num">{{ Format::inr($h['payable']) }}</td></tr>
            @endforeach
            <tr class="grand"><td colspan="10" style="text-align:right">Total:</td><td class="num">{{ Format::inr(array_sum(array_column($headRows, 'payable'))) }}</td></tr>
        </tbody>
    </table>
    <table>
        <colgroup><col style="width:3%"><col style="width:6%"><col style="width:6%"><col style="width:8%"><col style="width:8%"><col style="width:8%"><col style="width:13%"><col style="width:8%"><col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:5%"><col style="width:8%"></colgroup>
        <thead><tr>@foreach($columns as $c)<th>{{ $c[0] }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($groups as $g)
                @foreach($g['lines'] as $l)
                    <tr><td style="text-align:center">{{ $l['sr'] }}</td><td>{{ $l['range'] }}</td><td>{{ $l['voucher_sr'] }}</td><td>{{ $l['code'] }}</td><td>{{ $l['place'] }}</td><td>{{ $l['bill'] }}</td><td>{{ $l['party'] }}</td>
                        @foreach(['payable', 'sgst', 'cgst', 'tds', 'cess', 'deposit', 'other', 'ded', 'net'] as $k)<td class="num">{{ Format::inr($l[$k]) }}</td>@endforeach</tr>
                @endforeach
                <tr class="sub"><td colspan="7" style="text-align:right">Total {{ $g['range'] }} ({{ count($g['lines']) }})</td>@foreach(['payable', 'sgst', 'cgst', 'tds', 'cess', 'deposit', 'other', 'ded', 'net'] as $k)<td class="num">{{ Format::inr($g['sub'][$k]) }}</td>@endforeach</tr>
            @endforeach
            <tr class="grand"><td colspan="7" style="text-align:right">Grand total ({{ $count }} vouchers)</td>@foreach(['payable', 'sgst', 'cgst', 'tds', 'cess', 'deposit', 'other', 'ded', 'net'] as $k)<td class="num">{{ Format::inr($grand[$k]) }}</td>@endforeach</tr>
        </tbody>
    </table>
    @if($stamp)<div class="foot">{{ $stamp }}</div>@else<div class="foot">&nbsp;</div>@endif
</div>
</body>
</html>
