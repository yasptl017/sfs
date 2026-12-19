@include('admin.finance.docket-print._head', ['title' => 'Detail Abstract - Docket '.$docketNo, 'paper' => '215.9mm 355.6mm', 'css' => '
    .paper { width: 215.9mm; }
    .box { width: auto; } .box td { font-weight: 700; text-align: center; min-width: 30mm; font-size: 11pt; }
    .list th { background: #fce4cc !important; } .list td { font-size: 9pt; } .r { text-align: right; white-space: nowrap; } .c { text-align: center; }
    .total td { background: #f2f2f2; font-weight: 700; font-size: 11pt; }
    .sign { break-inside: avoid; page-break-inside: avoid; }
'])
@php
    $inr = fn ($x) => \App\Support\Format::inr((float) $x, 2);
    $office = 'SF '.preg_replace('/^SF\s+/i', '', $divisionName);
@endphp
<div class="paper">
@if($vouchers->isEmpty())
    No vouchers found for this docket - nothing to print.
@else
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:6px">
        <table class="box">
            <tr><td style="background:#ead1dc">Range</td><td style="background:#fff2cc">{{ $officeName }}</td></tr>
            <tr><td style="background:#cfe2f3">Docket No.</td><td style="background:#ffd966">{{ $docketNo }}</td></tr>
            <tr><td style="background:#fce5cd">Month</td><td style="background:#f3f3f3">{{ $month }}</td></tr>
        </table>
        <table class="box">
            <tr><td colspan="2" style="background:#cfe2f3; text-align:right">ક્રમાંક : અ/હસબ/ <span style="display:inline-block;width:28mm"></span> /{{ $yearCode }}</td></tr>
            <tr><td style="background:#fce5cd">Date</td><td style="background:#f3f3f3"></td></tr>
            <tr><td style="background:#ead1dc">Voucher Total</td><td style="background:#fff2cc">{{ $vouchers->count() }}</td></tr>
        </table>
    </div>
    <div style="font-weight:700; font-size:11pt; margin-bottom:5px">{{ mb_strtoupper($officeName) }} રેંજ નાં {{ $month }} માસનાં ડોકેટ નંબર {{ $docketNo }} ની વિગતો નીચે મુજબ છે.</div>
    <table class="list">
        <thead><tr>
            <th style="width:4%">Sr.</th><th style="width:6%">V. No.</th><th style="width:7%">Year</th><th style="width:11%">Scheme</th><th style="width:11%">Model</th>
            <th style="width:10%">Plot/Place Name</th><th style="width:30%">Party Name &amp; Description</th><th style="width:13%">Amount</th><th style="width:8%">Remarks</th>
        </tr></thead>
        <tbody>
            @foreach($vouchers as $v)
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td class="c">{{ $prefixes[$v->entry_type] ?? '' }}-{{ $v->serial_number }}</td>
                    <td class="c">{{ $v->scheme_year ?: $yearCode }}</td>
                    <td>{{ $v->scheme }}</td>
                    <td>{{ $v->model }}</td>
                    <td>{{ $v->place }}</td>
                    <td>
                        <b>{{ $v->party_name }}</b>
                        @foreach($v->items as $item)
                            <br>{{ $item->description }}@if($item->quantity !== null && $item->rate !== null), qua. {{ $item->quantity + 0 }}, {{ \Illuminate\Support\Str::startsWith(mb_strtolower((string) $item->unit), 'per') ? '' : 'Per ' }}{{ $item->unit }}@ {{ $item->rate + 0 }} = {{ round((float) $item->amount, 2) }}@else = {{ round((float) $item->amount, 2) }}@endif
                        @endforeach
                    </td>
                    <td class="r">₹{{ $inr($v->payable_total_amount) }}</td>
                    <td></td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="6"></td><td>Total</td><td class="r">₹{{ $inr($vouchers->sum(fn ($v) => (float) $v->payable_total_amount)) }}</td><td></td></tr>
        </tbody>
    </table>
    <div class="sign">
        <p>આથી પ્રમાણિત કરવામાં આવે છે કે, છેલ્લા ૩૦ દિવસમાં કામગીરી થયેલ હોય તેવા ઉપરોક્ત સિવાયના અન્ય કોઈ વાઉચર્સ ડિવીઝન કચેરીએ મોકલવાના બાકી રહેતા નથી.</p>
        <p>સાદર રવાના: નાયબ વન સંરક્ષકશ્રી, {{ $office }} વન વિભાગ - તરફ ઘટીત કાર્યવાહી સારૂ</p>
        <div style="margin-top:22mm; margin-left:auto; width:70mm; text-align:center; font-weight:700">DCF<br>{{ $office }} Division</div>
    </div>
@endif
</div>
</body>
</html>
