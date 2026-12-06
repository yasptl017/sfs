@php
    use App\Support\Format;
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : '';
    $officeName = $profile?->office_name_gujarati ?: ($profile?->office_name ?: 'સામાજિક વનીકરણ વિભાગ');
    $designation = $profile?->officer_designation_gujarati ?: 'નાયબ વન સંરક્ષક';
    $cheque = in_array($group, ['SBI', 'GRAMIN', 'DD'], true);
@endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - advice {{ $adviceNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 landscape; margin: 10mm 10mm 12mm 10mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 8.75pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.25; }
        .sheet { width: 277mm; margin: 6mm auto; background: #fff; padding: 6mm; box-sizing: border-box; }
        h1 { font-size: 11pt; font-weight: 700; text-align: center; margin: 0; }
        .meta { margin: 6px 0 8px; display: flex; justify-content: space-between; gap: 10mm; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; overflow-wrap: anywhere; vertical-align: middle; }
        th { background: #e8eef5; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .grand td { background: #dce6f1; font-weight: 700; border-top: 1.5pt solid #000; }
        .foot { margin-top: 12mm; display: flex; justify-content: space-between; align-items: flex-end; }
        .sign { text-align: right; white-space: pre-line; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ route('division.advices.bank-schedule', $adviceNo) }}">&larr; Bank schedules</a></div>
<div class="sheet">
    <h1>{{ $officeName }}</h1>
    <h1>{{ $title }}</h1>
    <div class="meta">
        <div>Advice no. <strong>{{ $adviceNo }}</strong> | Bill register no. {{ $first->bill_register_no }} | Advice date {{ $d($first->advice_date) }} | Financial year {{ $fy }}</div>
        <div>Remitter account no. <strong>{{ $settings->remitter_account_no }}</strong> {{ $settings->remitter_bank_name }} {{ $settings->remitter_branch_name }}</div>
    </div>
    <table>
        <colgroup><col style="width:4%"><col style="width:8%"><col style="width:18%"><col style="width:9%"><col style="width:14%"><col style="width:9%"><col style="width:13%"><col style="width:8%"><col style="width:11%"></colgroup>
        <thead><tr><th>Sr.</th><th>Range</th><th>Party name</th><th>PAN</th><th>Bank / branch</th><th>IFSC</th><th>Account no.</th><th>{{ $cheque ? 'Cheque no.' : 'Advice no.' }}</th><th>Net amount</th></tr></thead>
        <tbody>
            @foreach($rows as $i => $v)
                <tr><td class="num" style="text-align:center">{{ $i + 1 }}</td><td>{{ $v->range?->name }}</td><td>{{ $v->party_name }}</td><td>{{ $v->pan_card_no }}</td><td>{{ $v->bank_name }}{{ $v->branch ? ', '.$v->branch : '' }}</td><td>{{ $v->ifsc }}</td><td>{{ $v->account_no }}</td><td style="text-align:center">{{ $cheque ? $v->cheque_no : $adviceNo }}</td><td class="num">{{ Format::inr($v->net_amount) }}</td></tr>
            @endforeach
            <tr class="grand"><td colspan="8" style="text-align:right">Total ({{ $rows->count() }} payments)</td><td class="num">{{ Format::inr($total) }}</td></tr>
        </tbody>
    </table>
    <p>Rupees {{ $words }}</p>
    <div class="foot">
        <div>{{ $settings->accountant_name }}@if($settings->accountant_mobile)<br>Mobile: {{ $settings->accountant_mobile }}@endif</div>
        <div class="sign">{{ $settings->dcf_stamp_text ?: $designation."\n".$officeName }}</div>
    </div>
</div>
</body>
</html>
