@include('admin.finance.docket-print._head', ['title' => 'Bank Abstract - Docket '.$docketNo, 'paper' => '355.6mm 215.9mm', 'css' => '
    .paper { width: 355.6mm; }
    .box { width: auto; } .box td { font-weight: 700; text-align: center; min-width: 30mm; font-size: 11pt; }
    .list th { font-size: 8.5pt; } .list td { font-size: 8.5pt; } .r { text-align: right; white-space: nowrap; } .c { text-align: center; }
    .total td { background: #f2f2f2; font-weight: 700; }
    .net { font-weight: 700; font-size: 10pt !important; }
'])
@php
    $inr = fn ($x) => \App\Support\Format::inr((float) $x, 0);
    $office = 'SF '.preg_replace('/^SF\s+/i', '', $divisionName);
    $amounts = ['payable_total_amount' => 'Total Amount', 'deduction_sgst' => 'Total SGST', 'deduction_cgst' => 'Total CGST', 'deduction_igst' => 'Total IGST', 'deduction_labour_cess' => 'Total Labour Cess',
        'tds' => 'Total TDS', 'gpf' => 'Total GPF', 'cpf' => 'Total CPF', 'p_tax' => 'Total P. Tax', 'group_insurance' => 'Total Juth Vimo', 'total_deduction' => 'Total Deduction', 'net_amount' => 'Total Net Amount'];
@endphp
<div class="paper">
@if($partyRows->isEmpty())
    No vouchers found for this docket - nothing to print.
@else
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:8px">
        <table class="box">
            <tr><td style="background:#ead1dc">Range</td><td style="background:#fff2cc">{{ $officeName }}</td></tr>
            <tr><td style="background:#cfe2f3">Docket No.</td><td style="background:#ffd966">{{ $docketNo }}</td></tr>
            <tr><td style="background:#fce5cd">Month</td><td style="background:#f3f3f3">{{ $month }}</td></tr>
        </table>
        <div style="font-size:14pt; font-weight:700; align-self:center">Bank Abstract {{ $yearCode }}</div>
        <table class="box">
            <tr><td style="background:#fce5cd">Date</td><td style="background:#f3f3f3"></td></tr>
            <tr><td style="background:#ead1dc">No. of Parties</td><td style="background:#fff2cc">{{ $partyRows->count() }}</td></tr>
        </table>
    </div>
    <table class="list">
        <thead><tr style="background:#fce4cc">
            <th>Sr.</th><th style="width:11%">Party Name</th><th>Bank Name</th><th>Branch</th><th>IFSC</th><th>Account No.</th>
            @foreach($amounts as $label)<th>{{ $label }}</th>@endforeach
            <th style="width:6%">Remarks</th>
        </tr></thead>
        <tbody>
            @foreach($partyRows as $row)
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td><b>{{ $row['party_name'] }}</b></td><td>{{ $row['bank_name'] }}</td><td>{{ $row['branch'] }}</td><td>{{ $row['ifsc'] }}</td><td><b>{{ $row['account_no'] }}</b></td>
                    @foreach($amounts as $key => $label)<td class="r {{ $key === 'net_amount' ? 'net' : '' }}">₹{{ $inr($row[$key]) }}</td>@endforeach
                    <td></td>
                </tr>
            @endforeach
            <tr class="total">
                <td></td><td>Total</td><td class="c">---</td><td class="c">---</td><td class="c">---</td><td class="c">---</td>
                @foreach($amounts as $key => $label)<td class="r {{ $key === 'net_amount' ? 'net' : '' }}">₹{{ $inr($partyRows->sum($key)) }}</td>@endforeach
                <td></td>
            </tr>
        </tbody>
    </table>
    <p><b>Net amount in words:</b> {{ \App\Support\AmountInWords::rupees($partyRows->sum('net_amount')) }}</p>
    <div style="margin-top:22mm; margin-left:auto; width:70mm; text-align:center; font-weight:700; break-inside:avoid">DCF<br>{{ $office }} Division</div>
@endif
</div>
</body>
</html>
