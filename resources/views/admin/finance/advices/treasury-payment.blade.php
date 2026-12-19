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
        @page { @bottom-right { content: counter(page); } size: A4 portrait; margin: 10mm 8mm 12mm 8mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 9.5pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.25; }
        .sheet { width: 196mm; margin: 6mm auto; background: #fff; padding: 6mm; box-sizing: border-box; }
        h1 { font-size: 20pt; font-weight: 700; text-align: center; margin: 0 0 3mm; }
        h2, h3 { text-align: center; margin: 0 0 2mm; font-size: 11.5pt; } h3 { font-size: 11pt; margin-bottom: 5mm; }
        .meta { text-align: center; margin: 2px 0 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8.5pt; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; overflow-wrap: anywhere; vertical-align: middle; }
        th { background: #6d9eeb !important; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .sub td { background: #f3f6fa; font-weight: 700; }
        .grand td { background: #dce6f1; font-weight: 700; border-top: 1.5pt solid #000; }
        .sign { text-align: center; white-space: pre-line; }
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
    @php
        $billNo = \Illuminate\Support\Str::before((string) $first->bill_register_no, '/');
        $when = $first->advice_date ? \Illuminate\Support\Carbon::parse($first->advice_date) : null;
        // one line per payee account, within each range when grouped by range
        $segments = []; $current = [];
        foreach ($rows as $r) {
            if ($r['kind'] === 'voucher') {
                $key = mb_strtoupper(trim((string) $r['party'])).'|'.$r['account'];
                if (isset($current[$key])) { $current[$key]['net'] += $r['net']; } else { $current[$key] = $r; }
            } else {
                array_push($segments, ...array_values($current)); $current = []; $segments[] = $r;
            }
        }
        array_push($segments, ...array_values($current));
        $n = 0; $cols = $byRange ? 8 : 7;
    @endphp
    <h1>{{ config('statutory.recon_division_name') }} Forest Division</h1>
    <h2>{{ config($first->payment_mode === 'SNA' ? 'statutory.resolution_cheque' : 'statutory.resolution_ifms') }}</h2>
    <h3>STATEMENT SHOWING THE DETAILS OF NAME AND ACCOUNT NO. OF LABOURERS / PARTY FOR PAYMENT of {{ strtoupper($when?->format('F-Y') ?? '') }} (Bill No. {{ $billNo }})</h3>
    <table>
        <thead><tr><th style="width:4.5%">No.</th>@if($byRange)<th style="width:10.5%">Range</th>@endif<th>Beneficiary/Party Name</th><th style="width:12%">Pan Card No.</th><th style="width:15%">Bank Account No.</th><th style="width:11%">Bank Name</th><th style="width:11%">Branch</th><th style="width:13%">IFSC Code</th><th style="width:10%">Amount</th></tr></thead>
        <tbody>
            @foreach($segments as $r)
                @if($r['kind'] === 'subtotal')
                    <tr class="sub"><td colspan="{{ $cols }}" style="text-align:right">{{ $r['label'] }}</td><td class="num">{{ Format::inr($r['net'], 0) }}</td></tr>
                @else
                    <tr><td style="text-align:center">{{ ++$n }}</td>@if($byRange)<td>{{ $r['range'] }}</td>@endif<td>{{ $r['kind'] === 'gst' ? 'RESERVE BANK OF INDIA PAD (GST)' : $r['party'] }}</td><td>{{ $r['pan'] }}</td>
                        <td>{{ $r['kind'] === 'gst' ? ($r['bill_no'] ?: 'Not Entered: GST Challan No.') : $r['account'] }}</td><td>{{ $r['bank'] }}</td><td>{{ $r['branch'] ?? '' }}</td><td>{{ $r['ifsc'] }}</td><td class="num">{{ Format::inr($r['net'], 0) }}</td></tr>
                @endif
            @endforeach
            <tr class="grand"><td colspan="{{ $cols }}" style="text-align:right">Total:</td><td class="num">{{ Format::inr($totals['net'], 0) }}</td></tr>
        </tbody>
    </table>
    <p style="font-weight:700">Bill No. {{ $billNo }} on Dt. {{ $when?->format('d/m/Y') }} of Rs.{{ Format::inr($totals['net'], 0) }}/- In Words: Rupees {{ \App\Support\AmountInWords::number((int) round($totals['net'])) }} Only.</p>
    <div style="display:flex; justify-content:space-between; margin-top:16mm; break-inside:avoid">
        <div>Contact: {{ $settings->accountant_name }}<br>Mo.No.: {{ $settings->accountant_mobile }}<br>Office No.: {{ $profile?->phone }}</div>
        <div class="sign">{{ $settings->dcf_stamp_text ?: $designation."\n".$officeName }}</div>
    </div>
</div>
</body>
</html>
