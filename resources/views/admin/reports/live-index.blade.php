@php
    $u = auth()->user();
    $division = $u->isDivision();
    $range = $u->isRange();

    // one tile: title, what it gives, and how it opens. 'url' = a screen; 'period' = opens with the month/mode strip above; 'advice' = needs a chosen advice
    $link = fn (string $t, string $d, string $url) => ['t' => $t, 'd' => $d, 'url' => $url];
    $period = fn (string $t, string $d, string $url) => ['t' => $t, 'd' => $d, 'period' => $url];
    $advice = fn (string $t, string $d, string $url) => ['t' => $t, 'd' => $d, 'advice' => $url];
    $monthly = fn (string $t, string $d, string $type) => $period($t, $d, route('division.monthly-reports.print', ['report_type' => $type]));
    $live = fn (string $slug) => isset($reports[$slug]) ? $link($reports[$slug][0], $reports[$slug][1], route('reports.live.show', $slug)) : null;

    $sections = [];
    if ($division) {
        $sections['accounts'] = ['1. Monthly accounts for the Circle (D-36)', 'Choose the month, payment mode and bill type above, then open a statement.', [
            $monthly('Form-53 Abstract (D-36)', 'Demand, minor head, sub-head, object head: up to last month, during the month, progressive', 'form_53_abstract'),
            $monthly('Form-53 New (bill-wise)', 'Bill-wise expenditure of the month', 'form_53_new'),
            $period('Form No. 53 - Cash account', 'Certificate, cover, receipt side and debit side', route('reports.cash-account')),
            $period('Reconciliation - expenditure', 'Scheme and object head by month, April to March', route('reports.reconciliation', 'exp')),
            $period('Reconciliation - receipt', 'Departmental receipts by month', route('reports.reconciliation', 'receipt')),
            $period('Certificate (પ્રમાણપત્ર)', 'Gujarati certificate for the month', route('reports.reconciliation', 'certificate')),
            $period('Forwarding letter', 'Gujarati covering letter to the reconciliation unit', route('reports.reconciliation', 'forwarding')),
            $monthly('Reconciliation summary', 'Monthly Reports reconciliation statement', 'reconciliation'),
            $link('Monthly Reports screen', 'The same monthly statements with an on-screen preview and Excel / CSV', route('division.monthly-reports.index')),
        ]];
        $sections['payments'] = ['2. Payments and ePayment', 'Month-wise payment statements (they follow the strip above).', [
            $monthly('ePayment report (Form 63)', 'Every ePayment of the month', 'epayment_report'),
            $monthly('Challan report', 'GST and other challans', 'challan_report'),
            $monthly('Pay slips', 'Pay slips of the month', 'pay_slips'),
            $monthly('Range reports', 'Range-wise statements of the month', 'range_reports'),
            $link('Bill / Advice register', 'All advices: treasury details, GST challan, office order', route('division.advices.index')),
            $link('Advice + Range', 'Payable of every advice split by range', route('reports.advice-range')),
        ]];
        $deductions = [
            $monthly('Deduction reports', 'TDS, GST, labour cess and P.Tax of the month', 'deduction_reports'),
            $monthly('Deduction reports - yearly (વાર્ષિક)', 'The same for April up to the month', 'deduction_reports_yearly'),
            $monthly('GPF and NPS reports', 'Provident fund and pension deductions', 'gpf_nps_reports'),
        ];
        foreach ($periodKinds as $k => [$t, $d]) {
            $deductions[] = $period($t, $d.' (month, or year when chosen above)', route('reports.statutory', $k));
        }
        $deductions[] = $period('Bill tracking report', 'Every bill posted in the month with all its deductions', route('reports.bill-tracking'));
        $sections['deductions'] = ['3. Deductions and statutory recoveries', 'Month or year, from the strip above.', $deductions];
        $docs = [
            $advice('Office order (હુકમ)', 'With party-wise payment list, EDP code, head and class', url('division/advices/__A__/office-order')),
            $advice('Treasury payment report', 'Party, PAN, bank, IFSC, amount', url('division/advices/__A__/treasury-payment')),
            $advice('Treasury range-wise payment', 'The same, range by range', url('division/advices/__A__/treasury-payment?by=range')),
            $advice('Detail posting report', 'Range, budget code and deductions per voucher', url('division/advices/__A__/detail-posting')),
        ];
        foreach ($adviceKinds as $k => [$t, $d]) {
            $docs[] = $advice($t, $d, url('division/advices/__A__/report/'.$k));
        }
        $sections['advice'] = ['4. Documents of one advice (bill)', 'Choose the advice below, then open a document. The same buttons are on the advice page.', $docs];
        $sections['cashbook'] = ['5. Cash book, Form 35 and voucher numbers', 'Assign final numbers first, then print the set.', [
            $link('Docket prints - Form 32 voucher, Detail Abstract, Bank Abstract', 'Vouchers of one docket, Division or any range', route('finance.docket-print.index')),
            $link('Final voucher numbers, Form 35 and vouchers sorted', 'Contingency / Simple Receipt, one range or all', route('division.final-voucher-cashbook.index')),
            $link('Cash book - title, sticker, certificate, credit, debit', 'The whole cash-book set', route('division.final-voucher-cashbook.index')),
        ]];
    }

    $budget = [
        $link('Allotment vs Expenditure', 'Allotment, expenditure and pending of the year', route('reports.position')),
        $link('RNG budget', 'Allotment to a range against data entered and expenditure, per budget code', route('rfs.budget')),
    ];
    if ($division) {
        array_push($budget,
            $link('LC sheet', 'Allotment, expenditure, pending, L.C. issued and in hand', route('reports.lc-sheet')),
            $link('Summary (monthly Circle requirement)', 'Pending, requirement, balance LC and additional LC required', route('reports.summary')),
            $link('Summary reports (grant and expenditure)', 'Monthly grant and expenditure summaries', route('division.summary-reports.index')),
            $link('Wing-wise report', 'Expenditure and allotments grouped by wing', route('division.wing-report.index')),
            $link('Unit Register', 'Compare ranges by budget code', route('reports.unit-register')),
            $link('ModelWise 2.0', 'Scheme and model with multi-select and expenditure %', route('reports.model-wise-2')),
            $live('modelwise'), $live('schemerange'), $live('circlehistory'), $live('rangehistory'));
    }
    $sections['budget'] = [($division ? '6. ' : '1. ').'Allotment, L.C. and budget position', 'Live, from the allotment and voucher records.', array_values(array_filter($budget))];

    $analysis = [
        $division ? $link('Pending vouchers', 'Where each unapproved voucher is waiting', route('reports.pending-vouchers')) : null,
        $division ? $link('Rejected vouchers', 'Between two dates, with reasons', route('reports.rejected-vouchers')) : null,
        $live('partywise'), $live('plotwise'), $live('itemwise'), $live('workwise'), $live('deadstock'), $live('carhistory'),
        $link('Query builder', 'Choose columns, filters and order over the vouchers', route('reports.query-builder')),
    ];
    $sections['vouchers'] = [($division ? '7. ' : '2. ').'Voucher status and analysis', 'Search and export the vouchers.', array_values(array_filter($analysis))];

    if ($range) {
        $sections['range'] = ['3. Range printouts', 'Documents printed by the range office.', [
            $link('Docket prints - Form 32 voucher, Detail Abstract, Bank Abstract', 'Documents of one docket', route('finance.docket-print.index')),
            $link('Voucher print', 'Browse and print this range\'s vouchers', route('finance.voucher-print.index')),
            $link('Abstract print', 'Printable voucher abstracts', route('finance.abstract-print.index')),
            $link('Work order print', 'Work order details', route('finance.work-order-print.index')),
            $link('SOR limit report', 'SOR limit details of the range', route('finance.sor-limit-report.index')),
            $link('Vavetar register', 'The range\'s vavetar register', route('finance.vavetar-register.index')),
        ]];
    }
@endphp
<x-layouts.admin title="Reports & Statements | Forest Inventory" heading="Reports & Statements" subheading="Every report in one place, grouped by what it is used for">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center gap-2">
            <input id="rpFind" type="search" class="form-input max-w-sm" placeholder="Find a report..." aria-label="Find a report" autocomplete="off">
            @foreach($sections as $id => [$title])<a class="secondary-button min-h-8 px-3 py-1 text-xs" href="#{{ $id }}">{{ \Illuminate\Support\Str::after($title, '. ') }}</a>@endforeach
        </div>

        @if($division)
            <form class="flex flex-wrap items-end gap-3 rounded-lg border border-blue-200 bg-blue-50/60 p-4" onsubmit="return false">
                <div><label class="form-label" for="rp_month">Month</label><select id="rp_month" class="form-select">@foreach(\App\Support\ExpenditureReport::MONTHS as $m)<option @selected($m === $month)>{{ $m }}</option>@endforeach</select></div>
                <div><label class="form-label" for="rp_scope">Statements for</label><select id="rp_scope" class="form-select"><option value="month">The month</option><option value="year">April up to the month</option></select></div>
                <div><label class="form-label" for="rp_mode">Payment mode</label><select id="rp_mode" class="form-select"><option>IFMS</option><option>SNA</option><option>PFMS</option><option value="ALL">All</option></select></div>
                <div><span class="form-label">Bill type (IFMS)</span><div class="flex gap-3 pb-2 text-sm">@foreach(['Contingency', 'Simple Receipt'] as $b)<label class="flex items-center gap-1"><input type="checkbox" class="rp-bill" value="{{ $b }}" checked> {{ $b }}</label>@endforeach</div></div>
                <p class="text-xs text-slate-600">Used by the statements in sections 1-3.</p>
            </form>
        @endif

        @foreach($sections as $id => [$title, $hint, $tiles])
            <section id="{{ $id }}" class="rp-sec scroll-mt-20 rounded-xl border border-emerald-100 bg-white p-4 shadow-sm">
                <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
                <p class="mb-3 text-xs text-emerald-800">{{ $hint }}</p>
                @if($id === 'advice')
                    <select id="rp_advice" class="form-select mb-3 min-w-72" aria-label="Advice"><option value="">Choose an advice...</option>
                        @foreach($advices as $a)<option value="{{ $a->advice_no }}">Advice {{ $a->advice_no }} - Bill {{ strtok((string) $a->b, '/') }} - {{ $a->t }} - {{ $a->d ? \Illuminate\Support\Carbon::parse($a->d)->format('d-m-Y') : '' }} - {{ $a->n }} vouchers - {{ \App\Support\Format::inr($a->p, 0) }}</option>@endforeach
                    </select>
                @endif
                <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($tiles as $tile)
                        <a class="rp-tile rounded-lg border border-emerald-100 p-3 hover:border-emerald-400 hover:bg-emerald-50"
                           href="{{ $tile['url'] ?? ($tile['period'] ?? '#') }}" @isset($tile['period']) data-period="{{ $tile['period'] }}" @endisset @isset($tile['advice']) data-advice="{{ $tile['advice'] }}" @endisset>
                            <b class="block text-sm text-emerald-950">{{ $tile['t'] }}</b>
                            <span class="text-xs text-slate-500">{{ $tile['d'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <script>
        (function () {
            const value = (id) => document.getElementById(id)?.value;
            const open = (url) => window.open(url, '_blank');
            document.querySelectorAll('[data-period]').forEach((a) => a.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(a.dataset.period, window.location.href);
                url.searchParams.set('month', value('rp_month'));
                url.searchParams.set('scope', value('rp_scope'));
                url.searchParams.set('payment_mode', value('rp_mode'));
                document.querySelectorAll('.rp-bill:checked').forEach((c) => url.searchParams.append('bill_types[]', c.value));
                open(url.toString());
            }));
            document.querySelectorAll('[data-advice]').forEach((a) => a.addEventListener('click', (e) => {
                e.preventDefault();
                const n = value('rp_advice');
                if (!n) { alert('Choose an advice first.'); document.getElementById('rp_advice').focus(); return; }
                open(a.dataset.advice.replace('__A__', n));
            }));
            document.getElementById('rpFind').addEventListener('input', function () {
                const t = this.value.trim().toLowerCase();
                document.querySelectorAll('.rp-tile').forEach((a) => a.style.display = !t || a.textContent.toLowerCase().includes(t) ? '' : 'none');
                document.querySelectorAll('.rp-sec').forEach((s) => s.style.display = [...s.querySelectorAll('.rp-tile')].some((a) => a.style.display !== 'none') ? '' : 'none');
            });
        })();
    </script>
</x-layouts.admin>
