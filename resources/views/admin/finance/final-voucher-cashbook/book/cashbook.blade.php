@php $credit = $reportType === 'cashbook_credit'; @endphp
@include('admin.finance.final-voucher-cashbook.book._head', ['paper' => 'A4 portrait', 'margin' => '9mm 9mm 8mm', 'css' => '
    .cb td, .cb th { border: 0.6pt solid #000; padding: 2pt 4pt; vertical-align: middle; }
    .cb th { background: #ead1dc !important; font-size: 9pt; }
    .cb .title td { background: #a4c2f4; text-align: center; font-weight: 700; }
    .cb .sub td { background: #d9d9d9; text-align: center; font-weight: 700; font-size: 8pt; }
    .cb .carry td { background: #ffe599; font-weight: 700; text-align: right; }
    .cb .carry td.pageno { background: #000; color: #fff; text-align: center; }
    .folio { float: left; }
    .r { text-align: right; white-space: nowrap; } .c { text-align: center; }
    .v { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; margin: auto; font-size: 8.5pt; }
    .book-head td { border: 0.6pt solid #000; text-align: center; font-weight: 700; padding: 4pt; }
    .entry p { margin: 0; font-size: 7.2pt; line-height: 1.28; }
    .cb td { font-size: 7.8pt; }
    .later { background: #fff4e5; border: 1px solid #f0c27b; padding: 5px 10px; margin: 0 auto 10px; width: 190mm; font: 12px Arial, sans-serif; }
    .pg { break-after: page; page-break-after: always; }
    .pg:last-child { break-after: auto; page-break-after: auto; }
'])
@php $inr = fn ($x) => \App\Support\Format::inr((float) $x, 0); @endphp
@if($later->isNotEmpty())
    <div class="toolbar later">{{ $later->count() }} Cash Account entries of this month ({{ $inr($later->sum('amount')) }}) are dated after {{ $monthEnd }} and are left out. Correct their date or account month if they belong here.</div>
@endif
<div class="paper" id="book">
@if($vouchers->isEmpty() && $cash['total'] == 0)
    No treasury-approved vouchers for this month - nothing to print.
@else
    <div id="first-head">
        <table class="book-head">
            @if($credit)
                <tr><td rowspan="2" style="width:30%; font-size:11pt">{{ $officeShort }} Division</td><td style="font-size:8.5pt">(સ.મુ.વ.)-૧૧૮૭-૨,૦૦૦ રજી-૨-૨૦૦૯ સ.ઠ.મં.ખા.નં. ૫૪૭૭ તા.૦૨-૦૬-૨૦૧૧)</td><td style="width:18%; font-size:11pt">ફોર્મ:</td></tr>
                <tr><td style="font-size:15pt">જમા</td><td style="font-size:11pt; white-space:nowrap">માહે {{ $monthNumber }} :</td></tr>
            @else
                <tr><td style="width:12%; font-size:11pt">24</td><td style="font-size:11pt">ફોરેસ્ટ 300 જી.</td><td rowspan="2" style="width:20%; font-size:11pt">{{ $officeShort }} Division</td></tr>
                <tr><td style="font-size:11pt">રોકડ મેળ</td><td style="font-size:15pt">ઉધાર</td></tr>
            @endif
        </table>
    </div>
    <table class="cb" id="rows">
        @if($credit)
            <colgroup><col style="width:10%"><col style="width:5%"><col style="width:19%"><col><col style="width:11%"><col style="width:10%"></colgroup>
            <thead><tr><th>Date</th><th>બાબત નં</th><th>Details 1</th><th>Details 2</th><th>આવક</th><th>સેવાનું સદર</th></tr></thead>
            <tbody>
                @foreach($cash['credit'] as $row)
                    @if($row['kind'] === 'title')
                        <tr class="title"><td colspan="6">{{ $row['text'] }}</td></tr>
                    @elseif($row['kind'] === 'sub')
                        <tr class="sub"><td></td><td></td><td>{{ $row['cols'][0] }}</td><td>{{ $row['cols'][1] }}</td><td>Rs.</td><td></td></tr>
                    @else
                        <tr data-amount="{{ round($row['amount'], 2) }}"><td class="c">{{ $row['date'] }}</td><td class="c">{{ $row['no'] }}</td><td class="c">@foreach(explode(', ', (string) $row['ref']) as $ref)<span style="white-space:nowrap">{{ $ref }}{{ $loop->last ? '' : ',' }}</span> @endforeach</td><td>@isset($row['from'])<div>{{ $row['from'] }}</div>@endisset{{ $row['text'] }}</td><td class="r">{{ $inr($row['amount']) }}</td><td class="c">{{ $row['side'] }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        @else
            <colgroup><col style="width:4.5%"><col style="width:4.5%"><col style="width:4.5%"><col><col style="width:10%"><col style="width:9%"></colgroup>
            <thead><tr><th><div class="v">Date</div></th><th><div class="v">બાબત નં</div></th><th><div class="v">Voucher No.</div></th><th>Details</th><th>Amount</th><th>સેવાનું સદર</th></tr></thead>
            <tbody>
                @foreach($vouchers as $v)
                    <tr data-amount="{{ (float) $v->payable_total_amount }}" class="entry">
                        <td><div class="v">{{ \App\Support\VoucherBook::date($v->treasury_approval_date) }}</div></td>
                        <td><div class="v">{{ implode(', ', $cash['items'][$v->id] ?? []) }}</div></td>
                        <td><div class="v">{{ $v->treasury_voucher_no ?: '-' }} / {{ $v->voucher_no_final ?: 'not numbered' }}</div></td>
                        <td>@foreach($book->lines($v) as $line)<p>{{ $line }}</p>@endforeach</td>
                        <td class="r">{{ $inr($v->payable_total_amount) }}</td>
                        <td class="c">{{ $v->scheme }}</td>
                    </tr>
                @endforeach
                @if($cash['receipts'])
                    <tr class="title"><td colspan="6">{{ $receiptHeading }}</td></tr>
                    <tr class="sub"><td></td><td></td><td></td><td>Name / Villege</td><td>Rs.</td><td></td></tr>
                    @foreach($cash['receipts'] as $r)
                        <tr data-amount="{{ round($r['amount'], 2) }}" class="entry">
                            <td><div class="v">{{ $r['date'] }}</div></td><td class="c">{{ $r['no'] }}</td><td class="c">{{ $r['ref'] }}</td>
                            <td><p>{{ $r['from'] }}</p><p>{{ $r['text'] }}</p></td><td class="r">{{ $inr($r['amount']) }}</td><td class="c">{{ $r['side'] }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        @endif
    </table>
    @php $total = $credit ? $cash['total'] : (float) $vouchers->sum('payable_total_amount') + array_sum(array_column($cash['receipts'], 'amount')); @endphp
    <div id="closing">
        <table class="cb">
            <colgroup><col><col style="width:{{ $credit ? '11' : '12' }}%"><col style="width:{{ $credit ? '11' : '10' }}%"></colgroup>
            <tr class="carry"><td><span class="folio"></span>કુલ...</td><td>{{ $inr($total) }}</td><td></td></tr>
            @unless($credit)
                <tr class="carry"><td>હાથ પરની રોકડ સીલક...</td><td>0</td><td></td></tr>
                <tr class="carry"><td>એકંદરે કુલ...</td><td>{{ $inr($total) }}</td><td></td></tr>
            @endunless
        </table>
        @unless($credit)
            <div style="border:0.6pt solid #000; border-top:0; padding:6pt">
                <div class="c" style="font-weight:700; font-size:12pt">પ્રમાણપત્ર</div>
                <p style="text-indent:12mm">આથી પ્રમાણપત્ર આપવામાં આવે છે કે માહે: {{ $monthNumber }} ના માસિક હિસાબ બંધ કરતા માસના અંતે હાથ પરની સિલક રૂ. 0/-અંકે રૂપિયા શૂન્ય પુરા રહે છે. જે બરાબર છે અને મારા કબજામાં છે.</p>
                <div style="display:flex; justify-content:space-between; margin-top:12mm; font-weight:700">
                    <div>{{ $officeShort }}<br>Date: {{ $monthEnd }}</div>
                    <div class="c">Dy. Conservator of Forests<br>{{ $officeShort }}</div>
                </div>
            </div>
        @endunless
    </div>
    <script>
    // Splits the book into fixed pages so that each one shows the total brought forward and the total carried forward.
    window.addEventListener('load', function () {
        var book = document.getElementById('book'), table = document.getElementById('rows'), closing = document.getElementById('closing');
        var mm = 96 / 25.4, limit = 268 * mm, rows = Array.prototype.slice.call(table.tBodies[0].rows);
        var heights = rows.map(function (r) { return r.getBoundingClientRect().height; });
        var headHeight = document.getElementById('first-head').offsetHeight, colHeight = table.tHead.offsetHeight, carryHeight = 7 * mm;
        var pages = [], page = [], used = headHeight + colHeight + carryHeight;
        rows.forEach(function (row, i) {
            var need = heights[i];
            // a heading must not be left alone at the foot of a page
            for (var j = i; j + 1 < rows.length && !rows[j].dataset.amount; j++) need += heights[j + 1];
            // the last entry stays on the same page as the closing totals
            if (i === rows.length - 1) need += closing.offsetHeight;
            if (page.length && used + need > limit) { pages.push(page); page = []; used = colHeight + 2 * carryHeight; }
            page.push(row); used += heights[i];
        });
        pages.push(page);
        var fmt = function (n) { return Math.round(n).toLocaleString('en-IN'); };
        var carry = function (label, amount, no) {
            var tr = document.createElement('tr'); tr.className = 'carry';
            tr.innerHTML = (no ? '<td class="pageno" colspan="2">Page: ' + no + '</td><td colspan="2">' : '<td colspan="4">') + label + '</td><td>' + fmt(amount) + '</td><td></td>';
            return tr;
        };
        // the bound book has the credit side on the odd pages and the debit side on the even ones
        var folio = function (p) { return 2 * p + {{ $credit ? 1 : 2 }}; };
        var running = 0, head = document.getElementById('first-head'), frag = document.createDocumentFragment();
        pages.forEach(function (list, p) {
            var div = document.createElement('div'); div.className = 'pg';
            if (p === 0) div.appendChild(head);
            var t = table.cloneNode(false);
            Array.prototype.forEach.call(table.querySelectorAll('colgroup'), function (c) { t.appendChild(c.cloneNode(true)); });
            var thead = table.tHead.cloneNode(true), body = document.createElement('tbody');
            if (p > 0) thead.insertBefore(carry('આગળનો સરવાળો', running), thead.firstChild);
            list.forEach(function (r) { running += parseFloat(r.dataset.amount || 0); body.appendChild(r); });
            // the last page ends with the closing totals, which carry its page number
            if (p < pages.length - 1) body.appendChild(carry('આગળ લઈ ગયા...', running, folio(p)));
            else closing.querySelector('.folio').textContent = 'Page: ' + folio(p);
            t.appendChild(thead); t.appendChild(body); div.appendChild(t);
            if (p === pages.length - 1) div.appendChild(closing);
            frag.appendChild(div);
        });
        table.remove(); book.appendChild(frag);
    });
    </script>
@endif
</div>
</body>
</html>
