<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: "Noto Sans Gujarati", "Shruti", Calibri, Arial, sans-serif; font-size: 10px; color: #111; margin: 0; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        .meta { color: #444; margin: 0 0 8px; font-size: 10px; }
        .meta div { margin: 1px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }   /* repeat the heading on every printed page */
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #999; padding: 2px 4px; vertical-align: top; }
        th { background: #e6f0eb; text-align: left; }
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
        <thead><tr><th class="num">#</th>@foreach($headers as [$label, $type])<th class="{{ in_array($type, ['money', 'number'], true) ? 'num' : '' }}">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($rows as $i => $row)
            <tr><td class="num">{{ $i + 1 }}</td>
                @foreach($row as $c => $v)
                    @php($t = $headers[$c][1])
                    <td class="{{ in_array($t, ['money', 'number'], true) ? 'num' : '' }}">{{ $t === 'money' && is_numeric($v) ? \App\Support\Format::inr($v) : $v }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) + 1 }}">No records.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
