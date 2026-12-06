@php
    $u = auth()->user();
    $extra = array_values(array_filter([
        ['RNG Budget', 'Allotment given to a range against data entered, expenditure and the pending positions, per budget code.', route('rfs.budget')],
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
<x-layouts.admin title="Live reports | Forest Inventory" heading="Live reports" subheading="Calculated from the vouchers and allotment ledgers every time you open them">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($extra as [$title, $definition, $url])
            <a href="{{ $url }}" class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm hover:border-emerald-400">
                <h2 class="font-semibold text-slate-950">{{ $title }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $definition }}</p>
            </a>
        @endforeach
        @foreach($reports as $slug => [$title, $definition])
            <a href="{{ route('reports.live.show', $slug) }}" class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm hover:border-emerald-300">
                <h2 class="font-semibold text-slate-950">{{ $title }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $definition }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.admin>
