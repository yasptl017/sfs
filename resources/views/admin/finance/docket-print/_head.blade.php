<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: {{ $paper }}; margin: 8mm 8mm 10mm; @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt Arial, sans-serif; } }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; background: #e7e5e4; color: #000; font-size: 10pt; line-height: 1.3; }
        .toolbar { display: flex; gap: 10px; justify-content: center; margin-bottom: 12px; font-size: 13px; }
        .toolbar button, .toolbar a { border: 1px solid #065f46; background: #fff; color: #065f46; border-radius: 6px; padding: 5px 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .paper { background: #fff; margin: 0 auto 16px; padding: 8mm; box-shadow: 0 1px 6px rgba(0,0,0,.25); }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 0.6pt solid #000; padding: 3px 5px; vertical-align: middle; }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
            .paper { box-shadow: none; margin: 0; padding: 0; width: auto !important; }
        }
        {!! $css ?? '' !!}
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}">PDF</a>
    </div>
