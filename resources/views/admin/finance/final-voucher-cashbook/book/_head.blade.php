<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $data['report_title'] }} - {{ $monthLabel }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: {{ $paper }}; margin: {{ $margin ?? '10mm 10mm 12mm' }}; {!! $footer ?? '' !!} }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 14px; background: #e7e5e4; color: #000; font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 9pt; line-height: 1.35; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; align-items: center; margin-bottom: 12px; font: 13px Arial, sans-serif; }
        .toolbar a, .toolbar button { border: 1px solid #065f46; background: #fff; color: #065f46; border-radius: 6px; padding: 5px 12px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .toolbar a.on { background: #065f46; color: #fff; }
        .paper { width: 190mm; margin: 0 auto 14px; background: #fff; padding: 6mm; box-shadow: 0 1px 6px rgba(0,0,0,.25); }
        table { width: 100%; border-collapse: collapse; }
        @media print { body { padding: 0; background: #fff; } .toolbar { display: none; } .paper { box-shadow: none; margin: 0; padding: 0; width: auto; } }
        {!! $css ?? '' !!}
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}">PDF</a>
        <a href="{{ route('division.final-voucher-cashbook.export', array_merge(request()->query(), ['export' => 'xlsx'])) }}">Excel</a>
        <a href="{{ route('division.final-voucher-cashbook.export', array_merge(request()->query(), ['export' => 'xlsx', 'report_type' => 'final_numbers'])) }}">Final voucher nos. (Excel)</a>
        @foreach(['' => 'All bill types', 'Simple Receipt' => 'Simple Receipt', 'Contingency' => 'Contingency'] as $value => $label)
            <a class="{{ $billType === $value ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['bill_type' => $value ?: null]) }}">{{ $label }}</a>
        @endforeach
    </div>
