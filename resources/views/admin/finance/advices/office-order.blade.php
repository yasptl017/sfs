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
        .stamps.right { justify-content: flex-end; margin-top: 12mm; }
        .stamps.branch .stamp { flex: 0 0 55mm; }
        .closing { break-inside: avoid; }
        .stamps.right .stamp { flex: 0 0 72mm; font-weight: 700; }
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
            <label>Party list <select name="partywise"><option value="0" @selected(! $partywise)>Office order</option><option value="1" @selected($partywise)>With party-wise payment</option></select></label>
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
    @php
        $subjectDefault = 'બિલ ચુકવણી બાબત.';
        $scheme = $schemes->implode(', ');
        $subject = ($settings->subject_text && $settings->subject_text !== $subjectDefault) ? $settings->subject_text : 'વર્ષ: "'.$fy.'" અને "'.$scheme.'", યોજના અંતર્ગત વિવિધ કામગીરીઓના ચુકવણા કરવા બાબત.';
        $names = ['Reserve Bank of India - GST' => 'Reserve Bank of India (GST)', 'Labour Cess' => 'Labour Cess (9528)', 'Income Tax' => 'Income Tax (9510)', 'P.Tax' => 'Professional Tax (9570)', 'SD' => 'Security Deposit (9600)', 'GPF' => 'GPF Class-IV (9533)', 'NPS' => 'NPS (9534)'];
        $edpText = $edp->map(fn ($e, $code) => '"'.$code.'": Rs.'.number_format($e['amount'], 0, '.', ''))->implode(', ');
        // the Gujarati designation in the office profile often already names the office
        $stamp = fn () => '<div class="stamps right"><div class="stamp">'.e($designation).(str_contains($designation, $officeName) ? '' : '<br>'.e($officeName)).($settings->dcf_stamp_text ? '<br>'.e($settings->dcf_stamp_text) : '').'</div></div>';
    @endphp
    <div class="hdr">{{ $settings->office_order_header ?: (($profile?->office_name_gujarati && $profile?->office_address) ? $profile->office_name_gujarati."\n".$profile->office_address : "નાયબ વન સંરક્ષકશ્રીની કચેરી,\nસામાજિક વનીકરણ વિભાગ, સાબરકાંઠા\n૨૦૩, બહુમાળી ભવન, સાબરકાંઠા હિંમતનગર") }}</div>
    <div class="row2"><span>ઓફિસ ઓર્ડર નંબર- {{ $first->bill_order_outward_no ?: '________' }}</span><span>તા. {{ $d($first->advice_date) }}</span></div>

    <p><strong>વિષય:-</strong> {{ $subject }}</p>
    <p><strong>સંદર્ભ:-</strong> નાણા વિભાગના ઠરાવ ક્રમાંક- FD/Exp/e-file/4/2023/0053/Z (Treasuries) Date- 25/03/2026</p>
    <p style="text-align:center;font-weight:700">-: હુકમ :-</p>
    <p style="text-align:justify;text-indent:10mm">ઉપરોક્ત વિષય અન્વયેની યોજના અંતર્ગત અત્રેના વિભાગને વિવિધ વનીકરણ તથા વનીકરણ સલગ્ન કામગીરીઓ માટે નાણાંકીય લક્ષ્યાંકોની ફાળવણી કરવામાં આવેલ છે. સદર યોજના હેઠળ અત્રેના વિભાગીય કચેરી હેઠળની વિવિધ રેંજો હેઠળ હાથ ધરવામાં આવેલ વિવિધ વનીકરણ / વનીકરણ સલગ્ન કામગીરીઓ માટે નિયત થયેલ કાર્યપદ્ધતિ મુજબ નીચે વિગતે ખર્ચ મંજૂર કરી ચુકવણાં કરવાનો હુકમ કરવામાં આવે છે. આ અંગેનો ખર્ચ નીચે મુજબના સદરે પાડવાનો રહેશે.</p>

    <p style="line-height:1.55">
        Bill Type:- {{ $first->ifms_bill_type }}<br>
        Head:- {{ $headCodes->isNotEmpty() ? $headCodes->implode(', ') : '(head not in the Form 53 scheme table: '.$scheme.')' }}<br>
        Class:- {{ $classes->implode(', ') }}<br>
        EDP Code:- {{ $edpText }}<br>
        Total Amount:- {{ number_format($grand, 0, '.', '') }}
    </p>

    <table>
        <thead><tr><th style="width:7%">Sr. No.</th><th>Name of Work</th><th>Party Name</th><th style="width:20%">Amount (In Rs)</th><th style="width:12%">Remarks</th></tr></thead>
        <tbody>
            @foreach($lines as $i => $l)
                <tr><td class="num" style="text-align:center">{{ $i + 1 }}</td>
                    <td>@if($i === 0)Forestry / Forestry Related Work @else{{ $names[$l['label']] ?? $l['label'] }}@endif</td>
                    <td>@if($i === 0)Party Name - As Per Attach list @else As Per List @endif{{ $i === 0 && $first->gst_challan_no && $settings->gst_challan_display === 'merged_with_party' ? ' (GST challan '.$first->gst_challan_no.')' : '' }}</td>
                    <td class="num">{{ Format::inr($l['amount']) }}</td><td></td></tr>
            @endforeach
            <tr class="grand"><td colspan="3" style="text-align:right">Grand Total:</td><td class="num">{{ Format::inr($grand) }}</td><td></td></tr>
        </tbody>
    </table>

    @if($partywise)
        <p style="margin:6px 0 2px; break-after:avoid"><strong>Partywise Payment Details:-</strong></p>
        <table>
            <thead><tr><th style="width:7%">Sr. No.</th><th>Party Name</th><th style="width:16%">Taxable Amount</th><th style="width:16%">Gross Amount</th><th style="width:15%">Total Deduction</th><th style="width:16%">Net Amount</th></tr></thead>
            <tbody>
                @foreach($parties as $i => $pr)<tr><td class="num" style="text-align:center">{{ $i + 1 }}</td><td>{{ $pr['name'] }}</td><td class="num">{{ Format::inr($pr['taxable']) }}</td><td class="num">{{ Format::inr($pr['gross']) }}</td><td class="num">{{ Format::inr($pr['ded']) }}</td><td class="num">{{ Format::inr($pr['net']) }}</td></tr>@endforeach
                <tr class="grand"><td colspan="2" style="text-align:right">Total</td><td class="num">{{ Format::inr($parties->sum('taxable')) }}</td><td class="num">{{ Format::inr($parties->sum('gross')) }}</td><td class="num">{{ Format::inr($parties->sum('ded')) }}</td><td class="num">{{ Format::inr($parties->sum('net')) }}</td></tr>
            </tbody>
        </table>
    @endif

    {{-- the closing text travels with the signatures, so a second page never holds signatures alone --}}
    <div class="closing">
    @if($partywise)
        <p style="text-align:justify">આમ ઉપરોક્ત વિગતેનો કુલ રૂ. {{ Format::inr($grand, 0) }}/- નો ખર્ચ મંજૂર કરી રૂ. {{ Format::inr($totalDeduction, 0) }}/- કપાત કરી રૂ. {{ Format::inr($totalNet, 0) }}/- એજન્સી/પાર્ટી/લાભાર્થીઓને ચુકવવા મંજૂર કરવામાં આવે છે. જે અત્રેને ફાળવેલ ગ્રાન્ટની મર્યાદામાં ઉધારવામાં આવેલ છે.</p>
    @endif

    {!! $stamp() !!}
    @if($settings->account_branch_sign_count > 0)
        <div class="stamps branch" style="margin-top:6mm">@foreach(range(1, $settings->account_branch_sign_count) as $n)<div class="stamp">ખાતા શાખા</div>@endforeach</div>
    @endif
    <p style="margin-top:8mm"><strong>Passed for Payment Rs. {{ Format::inr($grand, 0) }}/-</strong><br>In Words:- {{ $words }}</p>
    @if($settings->dcf_stamp_count == 2){!! $stamp() !!}@endif
    <p style="margin-top:6mm">@if($treasury)પ્રતિ,<br>જિલ્લા તિજોરી અધિકારીશ્રી, હિંમતનગર - તરફ ચુકવણા અર્થે &nbsp; (સવિનય રવાના)@else પ્રતિ,<br>ખાતા શાખા, {{ $officeName }}.@endif</p>
    </div>
</div>
</body>
</html>
