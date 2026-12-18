@php
    use App\Support\Format;
    $officeName = $profile?->office_name_gujarati ?: ($profile?->office_name ?: 'સામાજિક વનીકરણ વિભાગ');
    $money = fn ($v) => Format::inr($v);
    $cols = ['allot' => 'Allotment', 'lc' => 'L.C.', 'p' => 'P_Exp', 'c' => 'C_Exp', 'total' => 'Total_Exp', 'lc_hand' => 'LC in hand', 'pend_exp' => 'Pending Exp', 'pend_lc' => 'Pending LC'];
    $bar = fn ($pct) => '<span style="display:inline-block;width:34px;height:5px;background:#e5e7eb;vertical-align:middle;margin-left:3px"><span style="display:block;height:5px;background:#15803d;width:'.min(100, max(0, $pct)).'%"></span></span>';
@endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wing-wise Report - {{ $month }} {{ $fy }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 landscape; margin: 8mm 7mm 10mm 7mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 7.75pt; color: #0f172a; margin: 0; background: #f8fafc; line-height: 1.25; }
        .sheet { width: min(283mm, calc(100% - 1rem)); margin: 1rem auto; background: #fff; padding: 6mm; box-sizing: border-box; border: 1px solid #e2e8f0; border-radius: .75rem; }
        h1 { font-size: 11pt; font-weight: 700; text-align: center; margin: 0; }
        .meta { text-align: center; font-size: 8.5pt; margin: 2px 0 6px; }
        .kpi { display: flex; gap: 4mm; margin: 4px 0 8px; }
        .kpi div { flex: 1; border: 0.5pt solid #333; padding: 3pt 5pt; text-align: center; }
        .kpi b { display: block; font-size: 9.5pt; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; vertical-align: middle; }
        th { background: #e8eef5; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .scheme td { background: #f3f6fa; font-weight: 700; }
        .head td { background: #e8eef5; font-weight: 700; }
        .wing td { background: #d6e2ee; font-weight: 700; }
        .grand td { background: #dce6f1; font-weight: 700; border-top: 1.5pt solid #000; }
        .note { font-size: 7pt; margin-top: 6px; color: #333; }
        .bar { position: sticky; top: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; background: rgb(236 253 245 / .98); border-bottom: 1px solid #d1fae5; padding: .75rem 1rem; box-shadow: 0 1px 3px rgb(15 23 42 / .08); font-family: Arial, sans-serif; font-size: .8125rem; }
        .bar form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; }
        .bar form > label { display: grid; gap: .3rem; color: #334155; font-weight: 600; }
        .bar form > span { color: #334155; font-weight: 600; }
        .bar form > span label { display: inline-flex; align-items: center; gap: .25rem; margin: .25rem .4rem .25rem 0; font-weight: 500; }
        .bar input[type="checkbox"] { accent-color: #047857; }
        .bar select, .bar button, .bar a { display: inline-flex; min-height: 2.375rem; align-items: center; border: 1px solid #cbd5e1; border-radius: .5rem; padding: .5rem .75rem; background: #fff; color: #334155; text-decoration: none; font: inherit; font-weight: 600; cursor: pointer; }
        .bar button:hover, .bar a:hover { border-color: #34d399; background: #f0fdf4; color: #065f46; }
        .bar form > button { border-color: #047857; background: #047857; color: #fff; }
        .bar form > button:hover { border-color: #065f46; background: #065f46; color: #fff; }
        .table-wrap { overflow-x: auto; }
        table { min-width: 64rem; }
        @media (max-width: 640px) { .bar form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; } .bar form > span { grid-column: 1 / -1; } .sheet { padding: 1rem; } .kpi { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; } }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; border: 0; border-radius: 0; } .table-wrap { overflow: visible; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">
    <form method="GET">
        <label>Month <select name="month">@foreach($months as $m)<option @selected($m === $month)>{{ $m }}</option>@endforeach</select></label>
        <label>Payment mode <select name="payment_mode">@foreach(['ALL', 'IFMS', 'SNA', 'PFMS'] as $p)<option @selected($p === $mode)>{{ $p }}</option>@endforeach</select></label>
        <span>Wing: @foreach($allWings as $w)<label><input type="checkbox" name="wing[]" value="{{ $w }}" @checked(in_array($w, $wings, true))> {{ $w }}</label> @endforeach <small>(none ticked = all)</small></span>
        <button>Show</button>
    </form>
    @include('partials.pdf-link')
    <button onclick="window.print()">Print / Save as PDF</button>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a> &middot; <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a> &nbsp;     <a href="{{ route('reports.index') }}">&larr; All reports</a>
</div>
<div class="sheet">
    <h1>{{ $officeName }}</h1>
    <h1>Wing-wise Report</h1>
    <div class="meta">Month: {{ $month }} &nbsp;|&nbsp; Financial year {{ $fy }} &nbsp;|&nbsp; Payment mode: {{ $mode }} &nbsp;|&nbsp; Wing: {{ $wings ? implode(', ', $wings) : 'All' }}</div>
    <div class="kpi">
        <div>Total Allotment<b>{{ $money($kpi['allot']) }}</b></div><div>P_Exp<b>{{ $money($kpi['p']) }}</b></div><div>C_Exp<b>{{ $money($kpi['c']) }}</b></div>
        <div>Total_Exp<b>{{ $money($kpi['total']) }}</b></div><div>LC in hand<b>{{ $money($kpi['lc_hand']) }}</b></div><div>% Exp of LC<b>{{ number_format($kpi['pct_lc'], 1) }}%</b></div>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Wing / Operating head / Scheme</th><th>Class</th>@foreach($cols as $l)<th>{{ $l }}</th>@endforeach<th>% Exp of LC</th><th>% Exp of Allot</th></tr></thead>
        <tbody>
            @forelse($rows as $r)
                <tr class="{{ $r['kind'] === 'class' ? '' : $r['kind'] }}">
                    @if($r['kind'] === 'class')
                        <td>{{ $r['wing'] }} / {{ $r['head'] }} / {{ $r['scheme'] }}</td><td>{{ $r['class'] }}</td>
                    @else
                        <td colspan="2" style="text-align:right">{{ $r['label'] }}</td>
                    @endif
                    @foreach(array_keys($cols) as $k)<td class="num">{!! $money($r[$k]) !!}</td>@endforeach
                    <td class="num">{{ number_format($r['pct_lc'], 1) }}% {!! $bar($r['pct_lc']) !!}</td><td class="num">{{ number_format($r['pct_allot'], 1) }}% {!! $bar($r['pct_allot']) !!}</td>
                </tr>
            @empty
                <tr><td colspan="12" style="text-align:center">No budget codes.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <p class="note">Allotment = latest Circle entry up to the month end; L.C. = L.C. issued up to the month end (a scheme + class under two operating heads carries it once); P_Exp / C_Exp = treasury-approved payable up to last month / in the month; LC in hand = L.C. - Total_Exp; Pending Exp = Allotment - Total_Exp; Pending LC = Allotment - L.C.</p>
</div>
</body>
</html>
