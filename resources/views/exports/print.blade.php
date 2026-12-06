<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    @php
        // page by width of the table (Module 6): up to 14 columns A4 landscape, wider ones Legal landscape with a smaller type
        $wide = count($headers) > 14;
        $page = $wide ? ['size' => 'legal landscape', 'margin' => '6mm 6mm 8mm 6mm', 'font' => '6.5pt', 'title' => '10pt'] : ['size' => 'A4 landscape', 'margin' => '8mm 7mm 10mm 7mm', 'font' => '7.5pt', 'title' => '11pt'];
        $ownSr = in_array(strtolower(trim((string) ($headers[0][0] ?? ''))), ['sr', 'sr.', 'sr no', 'sr. no.', '#'], true);   // the report already numbers its rows
        $minW = [];
        foreach ($headers as $c => [$label, $type]) {
            if (! in_array($type, ['money', 'number'], true)) {
                $longest = 0;
                foreach (array_slice($rows, 0, 200) as $r) { $longest = max($longest, mb_strlen((string) ($r[$c] ?? ''))); }
                $minW[$c] = $longest > 18 ? min(22, (int) ($longest / 2) + 6) : 0;   // long text columns keep a readable width
            }
        }
    @endphp
    <style>
        @page { size: {{ $page['size'] }}; margin: {{ $page['margin'] }}; }
        body { font-family: "Noto Sans Gujarati", "Arial", sans-serif; font-size: {{ $page['font'] }}; line-height: 1.25; color: #000; margin: 0; }
        h1 { font-size: {{ $page['title'] }}; font-weight: bold; margin: 0 0 3px; }
        .meta { color: #333; margin: 0 0 6px; font-size: 8.5pt; }
        .meta div { margin: 1px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }   /* repeat the heading on every printed page */
        tr { page-break-inside: avoid; }
        th, td { border: 0.5pt solid #333; padding: 2pt 3pt; vertical-align: middle; word-wrap: break-word; overflow-wrap: break-word; }
        th { background: #e8eef5; font-weight: bold; text-align: center; }
        tbody tr:nth-child(even) td { background: #fafbfd; }
        tr.subtotal-row td { background: #f3f6fa; font-weight: bold; }
        tr.grand-total-row td { background: #dce6f1; font-weight: bold; border-top: 1.5pt solid #000; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .bar { position: sticky; top: 0; background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; margin: -10px -10px 10px; font-family: Calibri, Arial, sans-serif; font-size: 13px; }
        .bar button { font-size: 13px; padding: 4px 12px; margin-right: 8px; cursor: pointer; }
        .wrap { padding: 10px; }
        @media print { .bar { display: none; } .wrap { padding: 0; } }
    </style>
</head>
<body>
<div class="wrap">
    <div class="bar">
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
        <button type="button" onclick="history.length > 1 ? history.back() : window.close()">Back</button>
        In the print window choose <strong>"Save as PDF"</strong> as the printer to get a PDF file. {{ number_format(count($rows)) }} rows.
    </div>
    <h1>{{ $title }}</h1>
    <div class="meta">
        @foreach($filters as $f)<div>{{ $f }}</div>@endforeach
        <div>{{ $generated }}</div>
        @if($cut)<div><strong>Only the first {{ number_format(count($rows)) }} rows are included - narrow the filters for the rest.</strong></div>@endif
    </div>
    <table>
        <thead><tr>@unless($ownSr)<th class="num">#</th>@endunless @foreach($headers as $c => [$label, $type])<th class="{{ in_array($type, ['money', 'number'], true) ? 'num' : '' }}" @if(!empty($minW[$c])) style="min-width: {{ $minW[$c] }}ch" @endif>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr class="{{ $classes[$i] ?? '' }}">@unless($ownSr)<td class="num">{{ empty($classes[$i]) ? $i + 1 : '' }}</td>@endunless
                @foreach($row as $c => $v)
                    @php($t = $headers[$c][1])
                    <td class="{{ in_array($t, ['money', 'number'], true) ? 'num' : '' }}">{{ $t === 'money' && is_numeric($v) ? \App\Support\Format::inr($v) : $v }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) + ($ownSr ? 0 : 1) }}">No records.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
