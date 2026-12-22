@php use App\Support\Format; $sig = $office['signature']; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form No. 53 - Cash Account {{ $month }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: 215.9mm 355.6mm; margin: 14mm 14mm 14mm 14mm; }
        body { font-family: 'Noto Sans Gujarati', 'Times New Roman', serif; font-size: 11pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.5; }
        .page { width: 188mm; min-height: 322mm; margin: 6mm auto; background: #fff; padding: 12mm; box-sizing: border-box; page-break-after: always; position: relative; }
        .page:last-child { page-break-after: auto; }
        h1 { font-size: 14pt; text-align: center; margin: 0 0 4mm; text-transform: uppercase; letter-spacing: .4px; }
        h2 { font-size: 12.5pt; text-align: center; margin: 0 0 2mm; }
        .c { text-align: center; }
        .small { font-size: 9pt; }
        .code { display: inline-block; border: 0.6pt solid #333; padding: 0 6px; font-weight: 700; font-family: Arial, sans-serif; font-size: 10pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 4mm; }
        th, td { border: 0.6pt solid #333; padding: 3pt 6pt; vertical-align: top; }
        th { background: #e8eef5; text-align: center; font-size: 10pt; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .sub td { font-weight: 700; background: #f3f6fa; }
        .grand td { font-weight: 700; background: #dce6f1; border-top: 1.6pt solid #000; }
        .head { font-size: 9.5pt; white-space: nowrap; }
        .sig { text-align: right; margin-top: 22mm; font-weight: 700; line-height: 1.4; }
        table.att { margin: 1mm 0 0; font-size: 10.5pt; }
        table.att td { padding: 0.5pt 6pt; line-height: 1.45; }
        .cert-title { text-align: center; font: italic 38pt 'EB Garamond', Garamond, 'Times New Roman', serif; text-decoration: underline; margin: 14mm 0 6mm; }
        .cert-title span { display: inline-block; text-decoration: none; font-style: normal; font-size: 34pt; margin: 0 12mm; }
        .cert { font-family: 'EB Garamond', Garamond, 'Times New Roman', serif; font-size: 18pt; line-height: 1.55; border: 0.8pt solid #000; padding: 8mm 4mm; }
        .cert p { margin: 0; text-align: justify; text-indent: 18mm; }
        .d36 { float: right; border: 1.2pt solid #000; font-size: 28pt; line-height: 1; padding: 4mm 10mm; margin-left: 6mm; }
        .side table { font-size: 11pt; font-weight: 700; }
        .side td { padding: 4pt 6pt; line-height: 1.3; }
        .side th { font-size: 10.5pt; padding: 4pt 6pt; }
        .side .inner-amt { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-size: 10pt; font-weight: 600; width: 16%; }
        .exam-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6pt 24pt; margin-top: 8mm; font-size: 9.5pt; }
        .lines { margin-top: 10mm; font-size: 9.5pt; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        .warn { background: #fff4e5; border-bottom: 1px solid #f0c27b; padding: 6px 12px; font-family: Arial, sans-serif; font-size: 12px; }
        @media print { body { background: #fff; } .page { margin: 0; padding: 0; width: auto; min-height: 0; page-break-after: always; } .page:last-child { page-break-after: auto; } .no-print { display: none !important; } .side td { padding: 3pt 5pt; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a> <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a> <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ $back }}">&larr; All reports</a></div>
<div class="no-print warn">{{ $note }}</div>

{{-- 1. certificate --}}
<div class="page">
    <div class="cert-title"><span>&#9884;</span>Certificate<span>&#9884;</span></div>
    <div class="cert"><p>Certified that with the exception of items on account of cash recoveries of service payments duly noted in the cash book and also with the subsidiary returns concerned. Certified that the balance in my hands on {{ $last }} dated Rs. NIL- only amounted by actual count to Rs. NIL- as shown in this form and that I am personally responsible, that the said balance was actually in my custody.</p></div>
    <table style="border:0;margin-top:10mm;font-size:14pt;font-style:italic"><tr><td style="border:0;padding:0">Place:- {{ $district ?: 'Sabarkantha' }}<br>Dt: {{ $last }}</td><td style="border:0;padding:0;text-align:right;font-weight:700">{{ $sig[0] }}<br>{{ $short }}</td></tr></table>
</div>

{{-- 2. cover --}}
<div class="page">
    <div class="d36">D-36</div>
    <p class="small" style="margin:0">(G.P.V.) 356-25,000-2-2004 PA-4*- (Leaves 6)</p>
    <p class="small" style="margin:0">G.M.F.D. No. 1790/33-A of 16-2-37, to the S.G.P. &amp; S. Bombay ]<br>Articles 114, 128 and 167, Bombay Forest Manual, Vol. 1.]</p>
    <h1 style="margin-top:8mm; clear:both; font-size:18pt">FORM No. 53-STATE ACCOUNTS</h1>
    <h2>Cash Account of the Dy. Conservator of Forest ~ {{ $short }}</h2>
    <div style="display:flex; justify-content:space-between; align-items:flex-start">
        <div style="font-weight:700; margin-top:6mm">For the month of {{ $month }}</div>
        <div>District - {{ $district }}<br><strong><em>Circle - {{ $circle ?: '________' }}</em></strong><br>Phone No. - {{ $phone ?: '-' }}<br>Fax No. - {{ $fax ?: '-' }}</div>
    </div>
    <p style="margin:2mm 0 0">No.- B/ACT/ &nbsp;&nbsp;&nbsp;&nbsp; of {{ $fy }}<br>{{ $short }}</p>
    <p class="small" style="margin-top:3mm">* Forwarded to the ACCOUNTANT - GENERAL, Gujarat State Rajkot under Article 430 of the Bombay Forest Manual Vol. I (Revised).</p>
    <p style="margin:3mm 0 0">The following statements + etc. are attached :</p>
    <table class="att">
        @foreach(['Form No. 35 with Voucher', 'Form No. 60 A', 'Schedule of Forest Advance', 'Schedule of Forest Remittance (Form No.36)', 'Schedule of Cheque (Form No.63)', 'Schedule of Professional Tax', 'Schedule of General Provident Fund', 'Schedule of Labour Cess',
            'Plus and Minus Memo of Forest Deposits', 'Schedule of Reserve Fund Deposit', 'Schedule of Income Tax', 'Schedule of Lost / Cancelled Cheque', 'Schedule of Inter Divisional Transfer', 'Schedule of Inter Departmental Transfer',
            'Annexure-I Treasury Certificate of Cheques', 'Annexure-II Treasury Certificate of Remittance'] as $a)<tr><td class="c" style="width:10%">{{ $loop->iteration }}</td><td>{{ $a }}</td><td style="width:12%"></td></tr>@endforeach
    </table>
    <div class="sig" style="margin-top:12mm">{{ $sig[0] }}<br>{{ $short }}</div>
    <div class="lines">Note (1) Bank return should not be submitted, but a note made at foot of this statement of the forms that are blank.<br>(2) Separate Form No. 35 may be prepared for each Major Head of receipt and expenditure.</div>
    <div class="exam-grid">
        <div>Examined by :-</div>
        <div>Asst. A.A.O. :-</div>
        <div>Auditor :-</div>
        <div>A.A.O. :-</div>
    </div>
</div>

{{-- 3. receipt side --}}
<div class="page side">
    <h1>FORM No. 53 (Receipt Side)</h1>
    <p class="c" style="margin:0"><strong>Month: {{ $month }}</strong> &nbsp;&nbsp; {{ $office['title'] }}</p>
    <table>
        <thead><tr><th style="width:10%">Date</th><th style="width:8%">No. of Item</th><th>Particular</th><th style="width:20%">Receipts Rs.</th><th style="width:12%">Head of Service</th></tr></thead>
        <tbody>
            @foreach($receipts as $i => [$text, $amount, $head])
                <tr>@if($loop->first)<td rowspan="{{ count($receipts) }}"></td>@endif<td class="num" style="text-align:center">{{ $i + 1 }}</td><td>{{ trim($head.' '.$text) }}</td><td class="num">{{ Format::inr($amount, 0) }}</td><td></td></tr>
            @endforeach
            <tr class="grand"><td colspan="3" style="text-align:right">TOTAL...</td><td class="num">{{ Format::inr($receiptTotal, 0) }}</td><td></td></tr>
        </tbody>
    </table>
</div>

{{-- 4. debit side --}}
<div class="page side">
    <h1>FORM No. 53 (Debit Side)</h1>
    <p class="c" style="margin:0"><strong>Month: {{ $month }}</strong> &nbsp;&nbsp; {{ $office['title'] }}</p>
    <table>
        <thead><tr><th style="width:10%">Date</th><th style="width:8%">No. of Item</th><th colspan="2">Particular</th><th style="width:20%">Payments Rs.</th><th style="width:12%">Head of Service</th></tr></thead>
        <tbody>
            @foreach($debits as $d)
                <tr class="{{ $d['kind'] === 'total' ? 'sub' : '' }}">
                    @if($loop->first)<td rowspan="{{ count($debits) }}"></td>@endif
                    <td class="num" style="text-align:center">{{ $d['no'] }}</td>
                    @if($d['kind'] === 'subline')
                        <td>{{ trim($d['head'].' '.$d['text']) }}</td>
                        <td class="inner-amt">{{ Format::inr($d['amount'], 0) }}</td>
                        <td class="num"></td>
                    @elseif($d['kind'] === 'total')
                        <td>{{ trim($d['head'].' '.$d['text']) }}</td>
                        <td class="inner-amt">{{ Format::inr($d['amount'], 0) }}</td>
                        <td class="num">{{ Format::inr($d['amount'], 0) }}</td>
                    @else
                        <td colspan="2">{{ trim($d['head'].' '.$d['text']) }}</td>
                        <td class="num">{{ Format::inr($d['amount'], 0) }}</td>
                    @endif
                    <td></td>
                </tr>
            @endforeach
            <tr class="grand"><td colspan="4" style="text-align:right">TOTAL...</td><td class="num">{{ Format::inr($debitTotal, 0) }}</td><td></td></tr>
        </tbody>
    </table>
    <div class="sig" style="margin-top:14mm">{{ $sig[0] }}<br>{{ $short }}</div>
</div>
</body>
</html>
