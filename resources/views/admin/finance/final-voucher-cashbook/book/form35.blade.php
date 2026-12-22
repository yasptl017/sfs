@php $sorted = $reportType === 'vouchers_sorted'; @endphp
@include('admin.finance.final-voucher-cashbook.book._head', ['paper' => 'A4 portrait', 'footer' => '@bottom-center { content: "'.($sorted ? 'Vouchers Sorted as per Form No. 35' : 'Form No. 35').', Page " counter(page) " of " counter(pages); font: 8.5pt Arial, sans-serif; }', 'css' => '
    .sheet-head { break-before: page; page-break-before: always; }
    .sheet-head:first-of-type { break-before: auto; page-break-before: auto; }
    .head { font-weight: 700; margin-bottom: 4mm; line-height: 1.45; }
    .list td { font-size: 7.4pt; line-height: 1.3; }
    .list td, .list th { border: 0; border-bottom: 0.5pt dashed #444; padding: 2pt 4pt; vertical-align: top; }
    .list th { border-bottom: 0.8pt solid #000; font-size: 9pt; background: #fff !important; }
    .vno { width: 11mm; text-align: center; }
    .vno span { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; font-size: 7.6pt; }
    .list td.amt, .amt { width: 22mm; text-align: right; white-space: nowrap; font-size: 8.4pt; }
    .group td { font-weight: 700; border-bottom: 0.5pt dashed #444; }
    .sub td { font-weight: 700; border-bottom: 1pt solid #1d4ed8; border-top: 1pt solid #1d4ed8; }
    .total td { font-weight: 700; background: #dbe4f5; border-bottom: 1pt solid #1d4ed8; }
    .grand { text-align: right; font-weight: 700; font-size: 13pt; margin-top: 6mm; padding: 3pt 4pt; border-top: 1.4pt solid #1d4ed8; border-bottom: 1.4pt solid #1d4ed8; }
    .entry { break-inside: avoid; page-break-inside: avoid; }
    .entry p { margin: 0 0 0.5pt; }
    .cover { text-align: center; min-height: 240mm; display: flex; flex-direction: column; justify-content: space-around; padding: 10mm; break-after: page; page-break-after: always; }
'])
@php $inr = fn ($x) => \App\Support\Format::inr((float) $x, 0); @endphp
<div class="paper">
    @if($heads->isEmpty())
        No treasury-approved vouchers for this month - nothing to print.
    @else
        @if($sorted)
            <div class="cover">
                <div style="font-size:19pt; font-weight:700">Final Voucher Numbers Sorted as per Form No. 35</div>
                <div style="font-size:14pt; font-weight:700">Do not send this report to A.G. Office</div>
                <div style="font-size:13pt; font-weight:700; font-style:italic">It is only to help you in arranging / sorting vouchers as per the order of Form No. 35.</div>
                <div style="font-size:11.5pt; font-weight:700">A. G. ઓફિસમાં વાઉચર્સ ને હેડ પ્રમાણે, જે ક્રમમાં મોકલવાના હોય, તેમાં મદદ મળે તેના માટે જ આ રિપોર્ટ છે. વાઉચર નો ફાઇનલ નંબર મેળવવા માટે મોબાઈલ અપલીકેશન નો ઉપયોગ કરવો જોઈએ, અને તે નંબર દરેક વાઉચર પર લખવો જોઈએ.</div>
            </div>
        @endif
        @foreach($heads as $h)
            <section class="sheet-head">
                <div class="head">@foreach($h['head'] as $line)<div>{{ $line }}</div>@endforeach</div>
                <table class="list">
                    <thead><tr><th class="vno">Tre.<br>/Div.<br>Vou. No.</th><th>{{ $sorted ? 'Range, Entry Type, Sr. No., Treasury Approval Date, Treasury Voucher No., ePayment Code' : 'Details' }}</th><th class="amt">Amount</th></tr></thead>
                    <tbody>
                        @foreach($h['groups'] as $title => $list)
                            <tr class="group"><td colspan="3">{{ $title }}</td></tr>
                            @foreach($list as $v)
                                <tr class="entry">
                                    @if($sorted)
                                        <td class="vno">{{ $v->voucher_no_final ?: '-' }}</td>
                                        <td>{{ implode(', ', array_filter([$book->rangeName($v), $v->entry_type, $v->serial_number, \App\Support\VoucherBook::date($v->treasury_approval_date), $v->treasury_voucher_no, $v->epayment_code])) }}</td>
                                    @else
                                        <td class="vno"><span>{{ $v->treasury_voucher_no ?: '-' }} / {{ $v->voucher_no_final ?: 'not numbered' }}</span></td>
                                        <td>@foreach($book->lines($v) as $line)<p>{{ $line }}</p>@endforeach</td>
                                    @endif
                                    <td class="amt">{{ $inr($v->payable_total_amount) }}</td>
                                </tr>
                            @endforeach
                            <tr class="sub"><td colspan="2">SubTotal for {{ $title }}</td><td class="amt">{{ $inr($list->sum('payable_total_amount')) }}</td></tr>
                        @endforeach
                        <tr class="total"><td colspan="2">Scheme Total: ({{ $h['scheme'] }})</td><td class="amt">{{ $inr($h['total']) }}</td></tr>
                    </tbody>
                </table>
                @if($loop->last)<div class="grand">Grand Total: &nbsp; {{ $inr($heads->sum('total')) }}</div>@endif
            </section>
        @endforeach
    @endif
</div>
</body>
</html>
