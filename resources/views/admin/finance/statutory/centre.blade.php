<x-layouts.admin title="Reports centre | Forest Inventory" heading="Reports centre" subheading="Every statement the Division prints, grouped by where it is used">
    <style>
        .rc-tile { display: block; border: 1px solid #d1e7dd; border-radius: .5rem; background: #fff; padding: .75rem 1rem; }
        .rc-tile:hover { border-color: #34a06b; background: #f3fbf6; }
        .rc-tile b { display: block; color: #0f3d2a; font-size: .9rem; }
        .rc-tile span { color: #64748b; font-size: .75rem; }
        .rc-sec { border: 1px solid #d1e7dd; border-radius: .75rem; background: #fff; padding: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .rc-sec h2 { font-weight: 700; color: #0f172a; }
        .rc-where { font-size: .75rem; color: #047857; margin-bottom: .6rem; }
    </style>
    <div class="space-y-5">
        <form id="rcFilter" class="flex flex-wrap items-end gap-3 rounded-lg border border-emerald-100 bg-white p-4 shadow-sm" onsubmit="return false">
            <div><label class="form-label" for="rc_month">Month</label><select id="rc_month" class="form-select">@foreach($months as $m)<option @selected($m === $month)>{{ $m }}</option>@endforeach</select></div>
            <div><label class="form-label" for="rc_scope">Statements for</label><select id="rc_scope" class="form-select"><option value="month">The month</option><option value="year">The year, April up to the month</option></select></div>
            <div><label class="form-label" for="rc_mode">Payment mode</label><select id="rc_mode" class="form-select"><option>IFMS</option><option>SNA</option><option>PFMS</option><option value="ALL">All</option></select></div>
            <div><span class="form-label">Bill type (IFMS)</span><div class="flex gap-3 pb-2 text-sm">@foreach($billTypes as $b)<label class="flex items-center gap-1"><input type="checkbox" class="rc-bill" value="{{ $b }}" checked> {{ $b }}</label>@endforeach</div></div>
            <p class="text-xs text-slate-500">These choices apply to the month / year / reconciliation statements below.</p>
        </form>

        <section class="rc-sec">
            <h2>1. One advice (bill) - documents that go to the treasury</h2>
            <p class="rc-where">Where: Bill / Advice &gt; Process Bill (Advice) &gt; open the advice &gt; the buttons at the top. Or choose an advice here.</p>
            <div class="flex flex-wrap items-end gap-3">
                <div><label class="form-label" for="rc_advice">Advice</label>
                    <select id="rc_advice" class="form-select min-w-72"><option value="">Choose an advice...</option>
                        @foreach($advices as $a)<option value="{{ $a->advice_no }}">Advice {{ $a->advice_no }} - Bill {{ strtok((string) $a->b, '/') }} - {{ $a->t }} - {{ $a->d ? \Illuminate\Support\Carbon::parse($a->d)->format('d-m-Y') : '' }} - {{ $a->n }} vouchers - {{ \App\Support\Format::inr($a->p, 0) }}</option>@endforeach</select></div>
            </div>
            <div class="mt-3 grid gap-2 md:grid-cols-2 xl:grid-cols-4">
                <a href="#" class="rc-tile" data-advice="{{ url('division/advices/__A__/office-order') }}"><b>Office order (હુકમ)</b><span>With party-wise payment list, EDP code, head and class</span></a>
                <a href="#" class="rc-tile" data-advice="{{ url('division/advices/__A__/treasury-payment') }}"><b>Treasury payment report</b><span>Party, PAN, bank, IFSC, amount; GST challan line</span></a>
                <a href="#" class="rc-tile" data-advice="{{ url('division/advices/__A__/treasury-payment?by=range') }}"><b>Treasury range-wise payment</b><span>The same, range by range with subtotals</span></a>
                <a href="#" class="rc-tile" data-advice="{{ url('division/advices/__A__/detail-posting') }}"><b>Detail posting report</b><span>Range, budget code, deductions per voucher</span></a>
                @foreach($adviceKinds as $k => [$t, $d])
                    <a href="#" class="rc-tile" data-advice="{{ url('division/advices/__A__/report/'.$k) }}"><b>{{ $t }}</b><span>{{ $d }}</span></a>
                @endforeach
            </div>
        </section>

        <section class="rc-sec">
            <h2>2. Statutory recoveries - month or year</h2>
            <p class="rc-where">Where: Reports centre (here) - or Monthly Reports &gt; Deduction Reports.</p>
            <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                @foreach($periodKinds as $k => [$t, $d])
                    <a href="#" class="rc-tile" data-period="{{ route('reports.statutory', $k) }}"><b>{{ $t }}</b><span>{{ $d }}</span></a>
                @endforeach
                <a href="#" class="rc-tile" data-period="{{ route('reports.bill-tracking') }}"><b>Bill tracking report</b><span>Every bill posted in the month: bill, EDP, voucher, gross, TDS, GST, L.S, NPS, GPF, P.Tax, net, ePayment code</span></a>
            </div>
        </section>

        <section class="rc-sec">
            <h2>3. Monthly accounts and reconciliation with the circle (D-36)</h2>
            <p class="rc-where">Where: Reports centre (here), Monthly Reports &gt; Form-53 Abstract for the abstract of expenditure.</p>
            <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                <a class="rc-tile" href="{{ route('division.monthly-reports.index') }}"><b>Form-53 Abstract (D-36)</b><span>Demand, minor head, sub-head, object head: up to last month, during the month, progressive</span></a>
                <a href="#" class="rc-tile" data-period="{{ route('reports.cash-account') }}"><b>Form No. 53 - Cash account</b><span>Certificate, cover with the list of statements, receipt side and debit side of the month</span></a>
                <a href="#" class="rc-tile" data-period="{{ route('reports.reconciliation', 'exp') }}"><b>Reconciliation - expenditure</b><span>Scheme and object head by month, April to March</span></a>
                <a href="#" class="rc-tile" data-period="{{ route('reports.reconciliation', 'receipt') }}"><b>Reconciliation - receipt</b><span>Departmental receipts by month</span></a>
                <a href="#" class="rc-tile" data-period="{{ route('reports.reconciliation', 'certificate') }}"><b>Certificate (પ્રમાણપત્ર)</b><span>Gujarati certificate for the month</span></a>
                <a href="#" class="rc-tile" data-period="{{ route('reports.reconciliation', 'forwarding') }}"><b>Forwarding letter</b><span>Gujarati covering letter to the reconciliation unit</span></a>
                <a class="rc-tile" href="{{ route('division.monthly-reports.index') }}"><b>ePayment, challan, pay slips, range reports</b><span>Monthly Reports</span></a>
            </div>
        </section>

        <section class="rc-sec">
            <h2>4. Cash book, Form 35 and final voucher numbers</h2>
            <p class="rc-where">Where: Monthly Reports &gt; Final Voucher / Cashbook.</p>
            <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                <a class="rc-tile" href="{{ route('division.final-voucher-cashbook.index') }}"><b>Form 35, vouchers sorted, final voucher numbers</b><span>Contingency / Simple Receipt, per range or all</span></a>
                <a class="rc-tile" href="{{ route('division.final-voucher-cashbook.index') }}"><b>Cash book - title, sticker, certificate, credit, debit</b><span>The whole cash-book set</span></a>
            </div>
        </section>

        <section class="rc-sec">
            <h2>5. Allotment, L.C. and position</h2>
            <p class="rc-where">Where: Live reports.</p>
            <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                <a class="rc-tile" href="{{ route('reports.live.index') }}"><b>All live reports</b><span>RNG budget, LC sheet, summary, unit registers, ModelWise, query builder</span></a>
                <a class="rc-tile" href="{{ route('reports.pending-vouchers') }}"><b>Pending vouchers</b><span>Where each unapproved voucher is waiting</span></a>
                <a class="rc-tile" href="{{ route('reports.rejected-vouchers') }}"><b>Rejected vouchers report</b><span>Between two dates, with reasons</span></a>
            </div>
        </section>
    </div>
    <script>
        (function () {
            const q = () => {
                const p = new URLSearchParams();
                p.set('month', document.getElementById('rc_month').value);
                p.set('scope', document.getElementById('rc_scope').value);
                p.set('payment_mode', document.getElementById('rc_mode').value);
                document.querySelectorAll('.rc-bill:checked').forEach((c) => p.append('bill_types[]', c.value));
                return p.toString();
            };
            document.querySelectorAll('[data-period]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); window.open(a.dataset.period + '?' + q(), '_blank'); }));
            document.querySelectorAll('[data-advice]').forEach((a) => a.addEventListener('click', (e) => {
                e.preventDefault();
                const n = document.getElementById('rc_advice').value;
                if (!n) { alert('Choose an advice first.'); return; }
                window.open(a.dataset.advice.replace('__A__', n), '_blank');
            }));
        })();
    </script>
</x-layouts.admin>
