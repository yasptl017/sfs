@php
    use App\Support\Format;
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : '';
    $officeName = $profile?->office_name_gujarati ?: ($profile?->office_name ?: 'સામાજિક વનીકરણ વિભાગ');
    $designation = $profile?->officer_designation_gujarati ?: 'નાયબ વન સંરક્ષક';
    $treasury = $settings->recipient_type === 'treasury_officer';
    $qs = fn (array $o) => request()->fullUrlWithQuery($o);
@endphp
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office order - advice {{ $adviceNo }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        @page { size: A4 portrait; margin: 12mm 12mm 14mm 12mm; }
        body { font-family: 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-size: 9.5pt; color: #000; margin: 0; background: #f3f4f6; line-height: 1.3; }
        .sheet { width: 186mm; margin: 8mm auto; background: #fff; padding: 8mm; box-sizing: border-box; }
        h1 { font-size: 12pt; font-weight: 700; text-align: center; margin: 0 0 2px; }
        .hdr { text-align: center; font-size: 11pt; font-weight: 700; white-space: pre-line; }
        .row2 { display: flex; justify-content: space-between; font-size: 9.5pt; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        th, td { border: 0.5pt solid #333; padding: 3pt 5pt; vertical-align: middle; }
        th { background: #e8eef5; text-align: center; }
        .num { text-align: right; white-space: nowrap; }
        .grand td { font-weight: 700; background: #dce6f1; border-top: 1.5pt solid #000; }
        .stamps { display: flex; justify-content: space-between; margin-top: 18mm; gap: 8mm; }
        .stamp { flex: 1; text-align: center; border-top: 0.5pt solid #000; padding-top: 3pt; font-size: 9pt; }
        .bar { background: #fffbe6; border-bottom: 1px solid #e0c96b; padding: 8px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        .bar form { display: inline-flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; }
        .bar label { display: inline-flex; gap: 4px; align-items: center; }
        .warn { background: #fee2e2; color: #991b1b; padding: 6px 12px; font-family: Arial, sans-serif; font-size: 13px; }
        @media print { body { background: #fff; } .sheet { margin: 0; padding: 0; width: auto; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="no-print">
    <div class="bar">
        @include('partials.pdf-link')
        <button onclick="window.print()">Print / Save as PDF</button>
        <a href="{{ route('division.advices.show', $adviceNo) }}">&larr; Advice {{ $adviceNo }}</a> &nbsp;
        <form method="GET">
            <label>Addressed to <select name="recipient_type"><option value="account_branch" @selected(! $treasury)>Account branch</option><option value="treasury_officer" @selected($treasury)>Treasury officer</option></select></label>
            <label>DCF stamps <select name="dcf_stamp_count">@foreach([1, 2] as $n)<option @selected($settings->dcf_stamp_count == $n)>{{ $n }}</option>@endforeach</select></label>
            <label>Account branch signs <select name="account_branch_sign_count">@foreach([0, 1, 2] as $n)<option @selected($settings->account_branch_sign_count == $n)>{{ $n }}</option>@endforeach</select></label>
            <label>GST <select name="gst_challan_display"><option value="separate" @selected($settings->gst_challan_display === 'separate')>Separate line</option><option value="merged_with_party" @selected($settings->gst_challan_display === 'merged_with_party')>Merged with party</option></select></label>
            <button>Apply</button>
        </form>
    </div>
    @if(! $tied)<div class="warn">The lines do not add up to the payable total of the advice - check the vouchers' deduction columns.</div>@endif
    @if(session('status'))<div class="bar">{{ session('status') }}</div>@endif
    <details class="bar"><summary>Header, subject and stamp text (saved as the default for all office orders)</summary>
        <form method="POST" action="{{ route('division.office-order-settings.save') }}" style="display:block">
            @csrf @method('PUT')
            <input type="hidden" name="recipient_type" value="{{ $settings->recipient_type }}"><input type="hidden" name="dcf_stamp_count" value="{{ $settings->dcf_stamp_count }}">
            <input type="hidden" name="account_branch_sign_count" value="{{ $settings->account_branch_sign_count }}"><input type="hidden" name="gst_challan_display" value="{{ $settings->gst_challan_display }}">
            <p><label style="display:block">Office address block (Gujarati)<br><textarea name="office_order_header" rows="3" style="width:100%">{{ old('office_order_header', $settings->office_order_header) }}</textarea></label></p>
            <p><label style="display:block">Subject line (વિષય)<br><textarea name="subject_text" rows="2" style="width:100%">{{ old('subject_text', $settings->subject_text) }}</textarea></label></p>
            <p><label style="display:block">Stamp / signature text (treasury reports)<br><textarea name="dcf_stamp_text" rows="2" style="width:100%">{{ old('dcf_stamp_text', $settings->dcf_stamp_text) }}</textarea></label></p>
            <button>Save as default</button> (the options above are saved too)
        </form>
    </details>
</div>

<div class="sheet">
    <div class="hdr">{{ $settings->office_order_header ?: $officeName }}</div>
    <h1>હુકમ</h1>
    <div class="row2"><span>જાવક નં.: {{ $first->bill_order_outward_no ?: '________' }}</span><span>તારીખ: {{ $d($first->advice_date) }}</span></div>

    <p>
        @if($treasury) પ્રતિ,<br>તિજોરી અધિકારીશ્રી, @else પ્રતિ,<br>ખાતા શાખા, {{ $officeName }}. @endif
    </p>
    <p><strong>વિષય:</strong> {{ $settings->subject_text ?: 'બિલ ચુકવણી બાબત.' }}</p>
    <p>Advice no. <strong>{{ $adviceNo }}</strong> &nbsp;|&nbsp; Bill register no. <strong>{{ $first->bill_register_no }}</strong> &nbsp;|&nbsp; Bill type: <strong>{{ $first->ifms_bill_type }}</strong> &nbsp;|&nbsp; Financial year {{ $fy }} &nbsp;|&nbsp; Vouchers: {{ $vouchers->count() }}</p>

    <table>
        <thead><tr><th>EDP code</th><th>Vouchers</th><th>Amount (Rs.)</th></tr></thead>
        <tbody>@foreach($edp as $code => $e)<tr><td class="num" style="text-align:center">{{ $code }}</td><td class="num">{{ $e['count'] }}</td><td class="num">{{ Format::inr($e['amount']) }}</td></tr>@endforeach</tbody>
    </table>

    <table>
        <thead><tr><th style="width:9%">Sr.</th><th>Particulars</th><th style="width:14%">Head</th><th style="width:24%">Amount (Rs.)</th></tr></thead>
        <tbody>
            @foreach($lines as $i => $l)
                <tr><td class="num" style="text-align:center">{{ $i + 1 }}</td><td>{{ $l['label'] }}@if($i === 0 && $first->gst_challan_no && $settings->gst_challan_display === 'merged_with_party') (GST challan {{ $first->gst_challan_no }})@elseif($l['label'] === 'Reserve Bank of India - GST' && $first->gst_challan_no) (challan {{ $first->gst_challan_no }})@endif</td><td style="text-align:center">{{ $l['code'] }}</td><td class="num">{{ Format::inr($l['amount']) }}</td></tr>
            @endforeach
            <tr class="grand"><td colspan="3" style="text-align:right">Grand Total</td><td class="num">{{ Format::inr($grand) }}</td></tr>
        </tbody>
    </table>
    <p><strong>Passed for Payment Rs. {{ Format::inr($grand) }}</strong><br>({{ $words }})</p>

    <div class="stamps">
        @if($settings->account_branch_sign_count > 0)
            @foreach(range(1, $settings->account_branch_sign_count) as $n)<div class="stamp">ખાતા શાખા</div>@endforeach
        @endif
        @foreach(range(1, $settings->dcf_stamp_count) as $n)<div class="stamp">{{ $designation }}<br>{{ $officeName }}</div>@endforeach
    </div>
    @if($treasury)<p style="margin-top:8mm">સવિનય રવાના.</p>@endif
</div>
</body>
</html>
