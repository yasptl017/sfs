@php
    $u = auth()->user();
    $extra = array_values(array_filter([
        ['Allotment vs Expenditure', 'Compare allotment, expenditure and pending amounts for the current year.', route('reports.position')],
        ['RNG Budget', 'Allotment given to a range against data entered, expenditure and the pending positions, per budget code.', route('rfs.budget')],
        $u->isRange() ? ['Voucher Print', 'Browse and print this range’s vouchers.', route('finance.voucher-print.index')] : null,
        $u->isRange() ? ['Abstract Print', 'Generate printable voucher abstracts.', route('finance.abstract-print.index')] : null,
        $u->isRange() ? ['Work Order Print', 'Browse and print work order details.', route('finance.work-order-print.index')] : null,
        $u->isRange() ? ['SOR Limit Report', 'Review the range’s SOR limit details.', route('finance.sor-limit-report.index')] : null,
        $u->isRange() ? ['Vavetar Register', 'Open the range’s vavetar register.', route('finance.vavetar-register.index')] : null,
        $u->isDivision() ? ['LC Sheet', 'Per scheme and object class: allotment, expenditure, pending positions, L.C. issued and in hand.', route('reports.lc-sheet')] : null,
        $u->isDivision() ? ['Summary (monthly Circle requirement)', 'By operating head, scheme and class: pending, requirement, balance LC and the additional LC required.', route('reports.summary')] : null,
        $u->isDivision() ? ['Unit Register', 'Budget codes x ranges: expenditure booked, data entered or allotment for a month range.', route('reports.unit-register')] : null,
        $u->isDivision() ? ['Unit Register 2.0', 'The same matrix with wing, operating head, scheme, budget code and model filters.', route('reports.unit-register-2')] : null,
        $u->isDivision() ? ['Wing-wise Unit Register', 'Unit Register 2.0 with the wing column.', route('reports.unit-register-wing')] : null,
        $u->isDivision() ? ['Advice + Range', 'Payable of every advice split by range, and the advice register with treasury results.', route('reports.advice-range')] : null,
        $u->isDivision() ? ['ModelWise 2.0', 'Allotment, expenditure and pending by scheme and model, with multi-select scheme / model / range, an expenditure-% range and a Pending-only switch.', route('reports.model-wise-2')] : null,
        $u->isDivision() ? ['Pending Vouchers', 'Vouchers the treasury has not approved, and where each one is waiting (range, Division, advice, treasury).', route('reports.pending-vouchers')] : null,
        $u->isDivision() ? ['Rejected Vouchers Report', 'Vouchers rejected between two dates, with the reason; download as PDF or Excel.', route('reports.rejected-vouchers')] : null,
        ['Query builder', 'Choose columns, up to three filters and an order over the vouchers; export what you see.', route('reports.query-builder')],
    ]));
@endphp
<x-layouts.admin title="Reports &amp; Statements | Forest Inventory" heading="Reports &amp; Statements" subheading="A single catalogue for monthly statements, division reports, and live operational reports">
    @if($u->isDivision())
        <section class="mb-8 space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-700">Monthly &amp; Division Statements</h2>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach([
                    ['Monthly Reports', 'Generate statutory monthly statements, Form 53, D-36 and deductions.', route('division.monthly-reports.index')],
                    ['Wing-wise Report', 'Review expenditure and allotments grouped by wing.', route('division.wing-report.index')],
                    ['Summary Reports', 'Prepare monthly grant and expenditure summaries.', route('division.summary-reports.index')],
                    ['Final Voucher Nos. & Cashbook', 'Assign final voucher numbers and generate Form 35 and cashbooks.', route('division.final-voucher-cashbook.index')],
                    ['Reports Centre', 'Open the division’s statutory and reconciliation statements.', route('reports.centre')],
                    ['Bill / Advice Reports', 'Generate Form 63, CMP, DBT and payslip reports.', route('division.bill-advice-reports.index')],
                ] as [$title, $definition, $url])
                    <a href="{{ $url }}" class="rounded-lg border border-blue-100 bg-blue-50/50 p-5 shadow-sm hover:border-blue-300">
                        <h3 class="font-semibold text-slate-950">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $definition }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-700">Live &amp; Operational Reports</h2>
        <p class="text-sm text-slate-500">Calculated from voucher and allotment records when opened.</p>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($extra as [$title, $definition, $url])
                <a href="{{ $url }}" class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm hover:border-emerald-400">
                    <h3 class="font-semibold text-slate-950">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ $definition }}</p>
                </a>
            @endforeach
            @foreach($reports as $slug => [$title, $definition])
                <a href="{{ route('reports.live.show', $slug) }}" class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm hover:border-emerald-300">
                    <h3 class="font-semibold text-slate-950">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ $definition }}</p>
                </a>
            @endforeach
        </div>
    </section>
</x-layouts.admin>
