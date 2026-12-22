@php
    use App\Support\Format;
    $cols = $spec['columns'];
    $money = fn ($v) => $v === null || $v === '' ? '' : Format::inr($v);
    $fmtDate = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : '';
    $hasGroups = collect($cols)->contains(fn ($c) => ! empty($c[3]));
    $size = $spec['compact'] ? '6.8pt' : ($spec['landscape'] ? '7.6pt' : '9pt');
    $sig = $office['signature'];
    $nowrap = $spec['nowrap'] ?? [];
    $widths = $spec['widths'] ?? [];
    $cell = fn ($key) => (in_array($key, $nowrap, true) ? 'white-space:nowrap;' : '').(isset($widths[$key]) ? 'width:'.$widths[$key].';' : '');
    $head = fn ($key) => isset($widths[$key]) ? 'min-width:'.$widths[$key].';' : '';
@endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $spec['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 {{ $spec['landscape'] ? 'landscape' : 'portrait' }}; margin: 10mm 10mm 12mm 10mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: {{ $size }}; color: #000; margin: 0; background: #f3f4f6; line-height: 1.28; }
        .sheet { width: {{ $spec['landscape'] ? '277mm' : '190mm' }}; margin: 6mm auto; background: #fff; padding: 7mm; box-sizing: border-box; }
        .office { text-align: center; font-size: 13pt; font-weight: 700; letter-spacing: .2px; margin: 0; }
        .res { text-align: center; font-size: 8.5pt; margin: 2px 0; }
        .title { text-align: center; font-weight: 700; font-size: 10.5pt; margin: 6px 0 2px; text-transform: none; }
        .subtitle { text-align: center; font-weight: 600; font-size: 9.5pt; margin: 0 0 6px; }
        .rule { border: 0; border-top: 1.5pt solid #1f3b2d; margin: 4px 0 6px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 1px 10mm; margin: 4px 0 8px; font-size: 8.5pt; }
        .meta div { border-bottom: 0.4pt dotted #999; padding: 1px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        @if($spec['compact']) th, td { padding: 1pt 2pt !important; line-height: 1.18; } .sign { margin-top: 4mm !important; break-inside: avoid; } @endif
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; vertical-align: middle; overflow-wrap: break-word; }
        th { background: {{ !empty($spec['blue']) ? '#5B95F9' : '#e8eef5' }}; text-align: center; font-weight: 700; color: #000; }
        tbody tr:nth-child(even) td { background: {{ !empty($spec['blue']) ? '#E8F0FE' : '#fafbfc' }}; }
        .num { text-align: right; white-space: nowrap; }
        .ctr { text-align: center; }
        .colno td { text-align: center; font-size: .85em; background: #f3f6fa !important; }
        tr.subtotal-row td { background: {{ !empty($spec['blue']) ? '#E8F0FE' : '#eef3f8' }} !important; font-weight: 700; }
        tr.grand-total-row td { background: {{ !empty($spec['blue']) ? '#AFC9F8' : '#dce6f1' }} !important; font-weight: 700; border-top: 1.5pt solid #000; }
        .lbl { text-align: right; }
        .after { margin-top: 8px; font-size: 9pt; font-weight: 600; }
        .sign { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 16mm; font-size: 9pt; }
        .sign .r { text-align: right; font-weight: 700; line-height: 1.35; }
        .verify { margin-top: 10px; font-size: 9pt; }
        .note { margin-top: 6px; font-size: 8pt; color: #555; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        .warn { background: #fff4e5; border-bottom: 1px solid #f0c27b; padding: 6px 12px; font-family: Arial, sans-serif; font-size: 12px; }
        @media print { body { background: #fff; @if($spec['compact']) font-size: 6pt; @endif } .sheet { margin: 0; padding: 0; width: auto; } @if($spec['compact']) th, td { padding: 1pt 1.5pt !important; border-color: #000 !important; } @endif @if(!empty($spec['blue'])) th { background: #5B95F9 !important; } tbody tr:nth-child(even) td, tr.subtotal-row td { background: #E8F0FE !important; } tr.grand-total-row td { background: #AFC9F8 !important; } @endif .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print bar">@include('partials.pdf-link') <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a> <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a> <button onclick="window.print()">Print / Save as PDF</button>
    @if(! empty($spec['back'])) <a href="{{ $spec['back'][0] }}">&larr; {{ $spec['back'][1] }}</a>@endif</div>
@if($spec['note'])<div class="no-print warn">{{ $spec['note'] }}</div>@endif
<div class="sheet">
    <p class="office">{{ $office['title'] }}</p>
    @foreach($spec['head'] as $h)<p class="res">{{ $h }}</p>@endforeach
    <hr class="rule">
    <p class="title">{{ $spec['title'] }}</p>
    @if($spec['subtitle'])<p class="subtitle">{{ $spec['subtitle'] }}</p>@endif
    @if($spec['meta'])<div class="meta">@foreach($spec['meta'] as $k => $v)<div><strong>{{ $k }}:</strong> {{ $v }}</div>@endforeach</div>@endif

    <table>
        <thead>
            @if($hasGroups)
                <tr>
                    @php $i = 0; $n = count($cols); @endphp
                    @while($i < $n)
                        @php $g = $cols[$i][3] ?? null; $j = $i; while ($g && $j + 1 < $n && ($cols[$j + 1][3] ?? null) === $g) { $j++; } @endphp
                        @if($g)<th colspan="{{ $j - $i + 1 }}">{{ $g }}</th>@else<th rowspan="2" style="{{ $head($cols[$i][1]) }}">{{ $cols[$i][0] }}</th>@endif
                        @php $i = $j + 1; @endphp
                    @endwhile
                </tr>
                <tr>@foreach($cols as $c)@if(! empty($c[3]))<th>{{ $c[0] }}</th>@endif @endforeach</tr>
            @else
                <tr>@foreach($cols as $c)<th style="{{ $head($c[1]) }}">{{ $c[0] }}</th>@endforeach</tr>
            @endif
            @if($spec['numbering'])<tr class="colno">@foreach($cols as $i => $c)<td>{{ $i + 1 }}</td>@endforeach</tr>@endif
        </thead>
        <tbody>
            @forelse($spec['rows'] as $r)
                @php $span = $r['_span'] ?? 0; @endphp
                <tr class="{{ $r['_class'] ?? '' }}">
                    @if(isset($r['_label']))<td colspan="{{ $span }}" class="lbl">{{ $r['_label'] }}</td>@endif
                    @foreach($cols as $i => $c)
                        @continue($i < $span)
                        @php $v = $r[$c[1]] ?? null; $t = $c[2] ?? 'text'; @endphp
                        @if($t === 'money')<td class="num">{{ $money($v) }}</td>
                        @elseif($t === 'rupee')<td class="num">{{ $v === null || $v === '' ? '' : Format::inr($v, 0) }}</td>
                        @elseif($t === 'number')<td class="ctr" style="{{ $cell($c[1]) }}">{{ $v }}</td>
                        @elseif($t === 'date')<td class="ctr" style="white-space:nowrap">{{ $fmtDate($v) }}</td>
                        @else<td style="{{ $cell($c[1]) }}">{{ $v }}</td>@endif
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($cols) }}" class="ctr">No data for this selection.</td></tr>
            @endforelse
        </tbody>
    </table>

    @foreach($spec['after'] as $line)<p class="after">{{ $line }}</p>@endforeach
    @if($spec['sign'] === 'verify')
        <p class="verify"><strong>Verification</strong><br>{{ $spec['verify_name'] ?: '____________' }}, {{ $sig[0] }}, {{ $sig[1] }} hereby certify that all the particulars furnished above are correct and complete.</p>
    @endif
    @if($spec['sign'] !== 'none')
        <div class="sign">
            <div>@if($spec['sign'] === 'contact')Contact: {{ $office['contact'] ?: '' }}<br>Mo.No.: {{ $office['contact_mobile'] }}<br>Office No.: {{ $office['office_phone'] }}@elseif($spec['sign'] === 'verify')@if($office['cardex'])Cardex No : {{ $office['cardex'] }}@endif @else Date: @endif</div>
            <div class="r">@if($spec['sign'] === 'verify')({{ $spec['verify_name'] ?: '____________' }})<br>@endif{{ $sig[0] }}<br>{{ $sig[1] }}</div>
        </div>
    @endif
</div>
</body>
</html>
