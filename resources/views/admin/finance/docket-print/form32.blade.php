@include('admin.finance.docket-print._head', ['title' => 'Form No. 32 General Voucher', 'paper' => '215.9mm 355.6mm', 'css' => '
    .paper { width: 215.9mm; }
    .sheet { border: 1.6pt solid #000; display: flex; flex-direction: column; min-height: 328mm; }
    .paper ~ .paper { page-break-before: always; break-before: page; }
    .sheet > table { border-style: hidden; }
    .b { font-weight: 700; } .r { text-align: right; } .c { text-align: center; } .big { font-size: 13pt; font-weight: 700; }
    .legal { font-size: 7.6pt; line-height: 1.35; }
    .title { background: #d9d9d9; text-align: center; font-size: 17pt; font-weight: 700; padding: 8px; }
    .band { background: #b7b7b7; text-align: center; font-size: 13pt; font-weight: 700; letter-spacing: 1px; border-top: 1.6pt solid #000; border-bottom: 1.6pt solid #000; padding: 3px; }
    .items th { background: #eee !important; font-size: 9pt; } .items td { font-size: 9pt; height: 5.6mm; line-height: 1.2; }
    .net { font-size: 15pt; font-weight: 700; white-space: nowrap; }
    .vertical { writing-mode: vertical-rl; transform: rotate(180deg); text-align: center; font-weight: 700; }
    .cert p { margin: 0 0 4px; line-height: 1.4; }
    .dashed td { border: 0.6pt dashed #000; vertical-align: top; }
    .foot { margin-top: auto; }
    .seal { text-align: center; vertical-align: bottom !important; }
'])

@forelse($vouchers as $v)
    @php
        $inr = fn ($x, $d = 2) => \App\Support\Format::inr((float) $x, $d);
        $date = fn ($x) => \App\Http\Controllers\Admin\Finance\DocketPrintController::date($x);
        $words = fn ($x) => 'Rupees '.\App\Support\AmountInWords::number((int) round((float) $x)).' Only';
        $party = $parties->get($v->party_code);
        $gross = (float) $v->payable_total_amount;
        $net = (float) $v->net_amount;
        $totalDeduction = (float) $v->total_deduction ?: $gross - $net;
        $additions = array_filter(['SGST' => (float) $v->sgst, 'CGST' => (float) $v->cgst, 'IGST' => (float) $v->igst, 'Labour Cess' => (float) $v->labour_cess, 'Adjustment' => (float) $v->adjustment]);
        $deductions = array_filter(['SGST' => (float) $v->deduction_sgst, 'CGST' => (float) $v->deduction_cgst, 'IGST' => (float) $v->deduction_igst, 'Labour Cess' => (float) $v->deduction_labour_cess,
            'TDS' => (float) $v->tds, 'GPF' => (float) $v->gpf, 'CPF' => (float) $v->cpf, 'P. Tax' => (float) $v->p_tax, 'Group Insurance' => (float) $v->group_insurance,
            'Deposit' => (float) $v->deposit_deduction_amount, 'Other' => (float) $v->other_deductions]);
        $recovered = collect($deductions)->map(fn ($amount, $label) => $label.': '.round($amount, 2))->implode(', ');
        $code = $v->unique_code ?: 'V'.$v->id;
        $blankRows = max(0, 7 - $v->items->count());
        $office = 'SF '.preg_replace('/^SF\s+/i', '', $divisionName);
    @endphp
    <div class="paper"><div class="sheet">
        <table>
            <tr>
                <td class="legal" style="width:74%">(સ.છા.વ.)૭૮-૨૦૦૦૦૦-૧૨-૯૮-અજ (છૂટક રોજ ખર્ચ), વન સંરક્ષણનું વનોનું લાભપ્રદ ઉપયોગ કરવાનું અને બીજું ખર્ચ - રા.ઠ.મ.વિ.ન. ૫૩૭૭ તા. ૨/૬/૧૧, વન નિયમ સંગ્રહ, ગ્રંથ-૧ ના નિયમો ૧૧૨, ૧૨૮, ૧૫૯ અને ૧૬૦</td>
                <td class="b c">Forest - 182 G</td>
            </tr>
            <tr>
                <td class="title">ફોર્મ નં. ૩૨ સામાન્ય વાઉચર</td>
                <td>Tre./Div. Voucher No. :- <b>{{ $v->voucher_no_final }}</b><br>Date:- <b>{{ $date($v->treasury_approval_date) }}</b></td>
            </tr>
            <tr><td colspan="2" class="b">સેવાનું સદર:- {{ $heads[$v->id] }}</td></tr>
        </table>
        <div class="band">DETAIL</div>
        <table>
            <tr class="b">
                <td style="width:26%">Division:-{{ $office }}</td>
                <td style="width:18%">Round:-{{ $v->round ?: '-' }}</td>
                <td style="width:24%">Beat:-{{ $v->beat ?: '-' }}</td>
                <td>Place:-{{ $v->place ?: '-' }}</td>
            </tr>
        </table>
        <table>
            <tr>
                <td style="width:66%">
                    <div class="big">Scheme:-{{ $v->scheme }}&nbsp;&nbsp; Year:-{{ $v->scheme_year ?: $yearCode }}</div>
                    <div class="big">Model:-{{ $v->model }}</div>
                </td>
                <td>
                    Register Name: <b>{{ $v->register_name }}</b><br>
                    Reg. Page No.:- <b>{{ $v->register_page_no }}</b><br>
                    Approval No.:- @if($party?->party_approval_no)<b>{{ $party->party_approval_no }}</b> મુજબ દર આકારવામાં આવેલ છે.@endif
                </td>
            </tr>
            <tr><td colspan="2"><b>Detail:-</b> {{ $v->description }}</td></tr>
        </table>
        <table>
            <tr><td style="width:50%"><b>Name:</b> <span class="big">{{ $v->party_name }}</span></td><td><b>Pan No.:</b> {{ $v->pan_card_no }}</td></tr>
            <tr><td><b>Bank:</b> {{ $v->bank_name }}</td><td><b>GST No.:</b> {{ $v->gst_no }} &nbsp; <b>Bill No.:</b> {{ $v->bill_no }}@if($v->bill_date), Dt: {{ $date($v->bill_date) }}@endif</td></tr>
            <tr><td><b>Branch:</b> {{ $v->branch }}</td><td><b>A/C No.:</b> <b>{{ $v->account_no }}</b> &nbsp; <b>IFSC:</b> {{ $v->ifsc }}</td></tr>
        </table>
        <table class="items">
            <thead><tr>
                <th style="width:5%">Sr.</th><th style="width:10%">From</th><th style="width:10%">To</th><th>Work Description</th>
                <th style="width:8%">Unit</th><th style="width:10%">Quantity</th><th style="width:11%">Rate</th><th style="width:14%">Amount</th>
            </tr></thead>
            <tbody>
                @foreach($v->items as $item)
                    <tr>
                        <td class="c">{{ $loop->iteration }}</td>
                        <td class="c">{{ $date($item->work_start_date) }}</td>
                        <td class="c">{{ $date($item->work_end_date) }}</td>
                        <td>{{ $item->description }}@if($item->work_order_no)<br><small>Work Order No.: {{ $item->work_order_no }}@if($item->work_order_date), Dt: {{ $date($item->work_order_date) }}@endif</small>@endif</td>
                        <td class="c">{{ $item->unit }}</td>
                        <td class="r">{{ $item->quantity !== null ? $item->quantity + 0 : '' }}</td>
                        <td class="r">{{ $item->rate !== null ? $inr($item->rate) : '' }}</td>
                        <td class="r">{{ $inr($item->amount) }}</td>
                    </tr>
                @endforeach
                @for($i = 0; $i < $blankRows; $i++)<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>@endfor
                <tr class="b"><td colspan="6">Remark:- {{ $v->remarks_by_rfo }}</td><td class="r">SUB TOTAL</td><td class="r">{{ $inr($v->sub_total ?? $v->items->sum('amount')) }}</td></tr>
            </tbody>
        </table>
        <table>
            <tr>
                <td style="width:30%">Approved Rate (%) of Tender</td>
                <td class="b c" style="width:12%">{{ ($v->approved_percent !== null ? $v->approved_percent + 0 : 100) }} %</td>
                <td class="r b">Payable Amount as per Tender % (Round off)</td>
                <td class="r" style="width:16%">{{ $inr($v->amount_as_per_approved_rate ?? $gross) }}</td>
            </tr>
            <tr>
                <td><b>Addition:</b> @foreach($additions as $label => $amount){{ $label }}: {{ $inr($amount) }}@if(!$loop->last), @endif @endforeach</td>
                <td colspan="2" class="r b">TOTAL Amount:</td>
                <td class="r b">{{ $inr($gross) }}</td>
            </tr>
            <tr>
                <td colspan="2"><b>Deduction:</b> @foreach($deductions as $label => $amount)<span style="display:inline-block;margin-right:12px"><b>{{ $label }}:</b> {{ $inr($amount) }}</span>@endforeach</td>
                <td class="r b">Total Deduction:</td>
                <td class="r">{{ $inr($totalDeduction) }}</td>
            </tr>
            <tr><td colspan="3" class="r net">Net Amount:</td><td class="r net">₹ {{ $inr($net) }}</td></tr>
        </table>
        <table class="cert">
            <tr>
                <td style="width:5%"><div class="vertical" style="margin:auto">Certificate</div></td>
                <td>
                    <p>1. વાઉચરમાં દર્શાવેલ વિગતે, નિયત માપસાઇઝ તથા જથ્થામાં મારી સીધી દેખરેખ હેઠળ કામગીરી થયેલ છે.</p>
                    <p>2. આથી પ્રમાણપત્ર આપવામાં આવે છે કે, વાઉચરમાં દર્શાવેલ કામગીરીની સ્થળ ચકાસણી કરેલ છે તથા કામગીરી સંતોષકારક રીતે પૂર્ણ થયેલ છે. ખર્ચ કામગીરીના પ્રમાણમાં બરાબર છે, બજેટ મર્યાદામાં છે. આ અંગેની નોંધ લગત રજીસ્ટર માં કરેલ છે. જેની મુળભૂત જવાબદારી અમારી રહે છે. તથા સદર કામગીરીનું ચુકવણું અન્ય કોઈ યોજના હેઠળ કરવામાં આવેલ નથી. મજકુરને ચુકવણું કરવા ભલામણ છે.</p>
                </td>
                <td style="width:26%; vertical-align:top">
                    <div class="c">સ્વીકારનારની સહી/ અંગુઠાની છાપ</div>
                    <div style="height:12mm; border-bottom:0.6pt dashed #000"></div>
                    <div style="margin-top:4px">ઈ-પેમેન્ટ કોડ :- <b>{{ $v->epayment_code }}</b></div>
                    <div style="margin-top:8px">તારીખ :-</div>
                    <div style="margin-top:8px">ઈ-પેમેન્ટ થી ચુકવ્યા</div>
                </td>
            </tr>
        </table>
        <div class="foot">
            <table class="dashed">
                <tr style="height:18mm">
                    <td class="c" style="width:20%">Verified<br><br><br>Divi. - Account Branch<br>{{ $office }}</td>
                    <td class="c" style="width:16%">Counter Sign<br><br><br>ACF<br>{{ $office }}</td>
                    <td><b>Passed for:-</b> RS. : <b>{{ $inr($gross, 0) }}</b>, In Words : {{ $words($gross) }}</td>
                </tr>
            </table>
            <table class="dashed">
                <tr>
                    <td colspan="3">RS. : <b>{{ $inr($net, 0) }}</b>, In Words : {{ $words($net) }}. Paid By Check / RTGS Through Bank.@if($recovered) And Recovered :: {{ $recovered }}.@endif</td>
                    <td class="c" style="width:28%">Dy. Conservator of Forests<br>{{ $office }} Division<br>{{ $office }}</td>
                </tr>
                <tr style="height:24mm">
                    <td class="seal" style="width:33%">Dy. Conservator of Forests<br>{{ $office }} Division<br>{{ $office }}</td>
                    <td style="width:6%; vertical-align:middle"><div class="vertical" style="margin:auto">Paid</div></td>
                    <td class="seal">Dy. Conservator of Forests<br>{{ $office }} Division<br>{{ $office }}</td>
                    <td>
                        <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:6px">
                            <span>{{ $officeName }}<br>{{ $prefixes[$v->entry_type] ?? '' }}-{{ $v->serial_number }}<br>{{ $yearCode }}</span>
                            {!! \App\Support\QrCode::svg($code, 76) !!}
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div></div>
@empty
    <div class="paper">No vouchers found for this docket - nothing to print.</div>
@endforelse
</body>
</html>
