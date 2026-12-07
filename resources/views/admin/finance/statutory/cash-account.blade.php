@php use App\Support\Format; $sig = $office['signature']; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form No. 53 - Cash Account {{ $month }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 portrait; margin: 14mm 14mm 14mm 14mm; }
        body { font-family: 'Noto Sans Gujarati', 'Times New Roman', serif; font-size: 11pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.5; }
        .page { width: 182mm; min-height: 265mm; margin: 6mm auto; background: #fff; padding: 12mm; box-sizing: border-box; page-break-after: always; position: relative; }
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
        ol.att { margin: 2mm 0 0 8mm; padding: 0; font-size: 10.5pt; line-height: 1.55; }
        .lines { margin-top: 10mm; font-size: 9.5pt; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        .warn { background: #fff4e5; border-bottom: 1px solid #f0c27b; padding: 6px 12px; font-family: Arial, sans-serif; font-size: 12px; }
        @media print { body { background: #fff; } .page { margin: 0; padding: 0; width: auto; min-height: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <button onclick="window.print()">Print / Save as PDF</button> <a href="{{ $back }}">&larr; Reports Centre</a></div>
<div class="no-print warn">{{ $note }}</div>

{{-- 1. certificate --}}
<div class="page">
    <h1 style="margin-top:20mm">Certificate</h1>
    <p style="text-align:justify;text-indent:14mm">Certified that with the exception of items on account of cash recoveries of service payments duly notes in the cash book and also with the subsidiary return sconcerned. Certified that the balance in my hands on {{ $last }} dated Rs.NIL- only amounted by actual count to Rs.NIL- as shown in this form and that I am personally responsible, that the said balance was actually in My custody.</p>
    <table style="border:0;margin-top:16mm"><tr><td style="border:0;padding:0">Place:- {{ $district ?: 'Sabarkantha' }}<br>Dt: {{ $last }}</td><td style="border:0;padding:0;text-align:right;font-weight:700">{{ $sig[0] }}<br>{{ $short }}</td></tr></table>
</div>

{{-- 2. cover --}}
<div class="page">
    <p class="small" style="margin:0">(G.P.V.) 356-25,000-2-2004 PA-4*- (Leaves 6)</p>
    <p style="margin:0"><span class="code">D-36</span></p>
    <p class="small" style="margin:2mm 0 0">G.M.F.D. No. 1790/33-A of 16-2-37, to the S.G.P. &amp; S. Bombay ]<br>Articles 114, 128 and 167, Bombay Forest Manual, Vol. 1.]</p>
    <h1 style="margin-top:6mm">FORM No. 53-STATE ACCOUNTS</h1>
    <h2>Cash Account of the Dy. Conservator of Forest ~ {{ $short }}</h2>
    <p class="c" style="margin:0">District - {{ $district }}</p>
    <p class="c" style="margin:0">For the month of {{ $month }} &nbsp;&nbsp; Circle - {{ $circle ?: '________' }}</p>
    <p style="text-align:right;margin:0">Phone No. - {{ $phone ?: '-' }}<br>Fax No. - {{ $fax ?: '-' }}</p>
    <p style="margin:2mm 0 0">No.- B/ACT/ &nbsp;&nbsp;&nbsp;&nbsp; of {{ $fy }}<br>{{ $short }}</p>
    <p class="small" style="margin-top:3mm">* Forwarded to the ACCOUNTANT - GENERAL, Gujarat State Rajkot under Article 430 of the Bombay Forest Manual Vol. I (Revised).</p>
    <p style="margin:3mm 0 0">The following statements + etc. are attached :</p>
    <ol class="att">
        @foreach(['Form No. 35 with Voucher', 'Form No. 60 A', 'Shedule of Forest Advance', 'Shedule of Forest Remittance (Form No.36)', 'Shedule of Cheque (Form No.63)', 'Schedule of Profes Tax', 'Schedule of General Providant Fund', 'Schedule of Labour Cess',
            'Plus and Minus Memo of Forest Deposits', 'Schedule of Reserve Fund Deposit', 'Schedule of Income Tax', 'Schedule of Lost / Cancelled Cheque', 'Schedule of Inter Divisional Transfer', 'Schedule of Inter Departmental Transfer',
            'Annexure-I Treasury Certificate of Cheques', 'Annexure-II Treasury Certificate of Remittance'] as $a)<li>{{ $a }}</li>@endforeach
    </ol>
    <div class="sig" style="margin-top:12mm">{{ $sig[0] }}<br>{{ $short }}</div>
    <div class="lines">Note (1) Bank return should not be submitted, but a note made at foot of this statement of the forms that are blank.<br>(2) Separated Form No. 35 may be prepared for each Major Head of receipt and expenditure.<br><br>Examined by :- Asst.A.AO :- &nbsp;&nbsp;&nbsp;&nbsp; Auditor :- A.AO :-</div>
</div>

{{-- 3. receipt side --}}
<div class="page">
    <h1>FORM No. 53 (Receipt Side)</h1>
    <p class="c" style="margin:0"><strong>Month: {{ $month }}</strong> &nbsp;&nbsp; {{ $office['title'] }}</p>
    <table>
        <thead><tr><th style="width:11%">Date</th><th style="width:9%">No. of Item</th><th>Particular</th><th style="width:19%">Receipts Rs.</th><th style="width:22%">Head of Service</th></tr></thead>
        <tbody>
            @foreach($receipts as $i => [$text, $amount, $head])
                <tr><td></td><td class="num" style="text-align:center">{{ $i + 1 }}</td><td>{{ $text }}</td><td class="num">{{ Format::inr($amount, 0) }}</td><td class="head">{{ $head }}</td></tr>
            @endforeach
            <tr class="grand"><td colspan="3" style="text-align:right">TOTAL...</td><td class="num">{{ Format::inr($receiptTotal, 0) }}</td><td></td></tr>
        </tbody>
    </table>
</div>

{{-- 4. debit side --}}
<div class="page">
    <h1>FORM No. 53 (Debit Side)</h1>
    <p class="c" style="margin:0"><strong>Month: {{ $month }}</strong> &nbsp;&nbsp; {{ $office['title'] }}</p>
    <table>
        <thead><tr><th style="width:11%">Date</th><th style="width:9%">No. of Item</th><th>Particular</th><th style="width:19%">Payments Rs.</th><th style="width:22%">Head of Service</th></tr></thead>
        <tbody>
            @foreach($debits as $d)
                <tr class="{{ $d['kind'] === 'total' ? 'sub' : '' }}"><td></td><td class="num" style="text-align:center">{{ $d['no'] }}</td><td>{{ $d['text'] }}</td><td class="num">{{ Format::inr($d['amount'], 0) }}</td><td class="head">{{ $d['head'] }}</td></tr>
            @endforeach
            <tr class="grand"><td colspan="3" style="text-align:right">TOTAL...</td><td class="num">{{ Format::inr($debitTotal, 0) }}</td><td></td></tr>
        </tbody>
    </table>
    <div class="sig">{{ $sig[0] }}<br>{{ $short }}</div>
</div>
</body>
</html>
