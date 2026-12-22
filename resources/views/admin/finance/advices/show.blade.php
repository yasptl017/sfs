@php
    use App\Support\Format;
    $d = fn ($v) => $v ? substr((string) $v, 0, 10) : '';
    $locked = $vouchers->contains(fn ($v) => $v->treasury_status === 'Approved');
@endphp
<x-layouts.admin title="Advice {{ $adviceNo }} | Forest Inventory" heading="Advice {{ $adviceNo }}" subheading="{{ $first->ifms_bill_type }} - bill register {{ $first->bill_register_no }}">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center gap-2">
            <a class="secondary-button" href="{{ route('division.advices.index') }}">&larr; Advices</a>
            <a class="primary-button" target="_blank" href="{{ route('division.advices.office-order', $adviceNo) }}">Office order (હુકમ)</a>
            <a class="secondary-button" target="_blank" href="{{ route('division.advices.office-order', [$adviceNo, 'partywise' => 1]) }}">Office order with party-wise payment</a>
            <a class="secondary-button" target="_blank" href="{{ route('division.advices.detail-posting', $adviceNo) }}">Detail posting</a>
            @foreach(\App\Http\Controllers\Admin\Finance\StatutoryReportController::ADVICE_KINDS as $k => [$t, $dsc])<a class="secondary-button" target="_blank" title="{{ $dsc }}" href="{{ route('division.advices.report', [$adviceNo, $k]) }}">{{ $t }}</a>@endforeach
            <a class="secondary-button" target="_blank" href="{{ route('division.advices.treasury-payment', $adviceNo) }}">Treasury payment report</a>
            <a class="secondary-button" target="_blank" href="{{ route('division.advices.treasury-payment', [$adviceNo, 'by' => 'range']) }}">Range-wise treasury payment</a>
            @if($vouchers->every(fn ($v) => $v->payment_mode === 'SNA'))<a class="secondary-button" href="{{ route('division.advices.bank-schedule', $adviceNo) }}">Bank schedules (cheque / NEFT)</a>@endif
        </div>
        @if($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <div class="grid gap-3 sm:grid-cols-4">
            @foreach([['Vouchers', $vouchers->count()], ['Payable', Format::inr($vouchers->sum('payable_total_amount'))], ['Deduction', Format::inr($vouchers->sum('total_deduction'))], ['Net', Format::inr($vouchers->sum('net_amount'))]] as [$l, $v])
                <div class="rounded-lg border border-emerald-100 bg-white px-4 py-3"><div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $l }}</div><div class="mt-1 text-lg font-bold text-slate-950">{{ $v }}</div></div>
            @endforeach
        </div>

        <div class="overflow-x-auto rounded-lg border border-emerald-100 bg-white">
            <table class="data-table compact-data-table">
                <thead><tr><th>EDP code</th><th class="text-right">Vouchers</th><th class="text-right">Payable</th><th class="text-right">Net</th></tr></thead>
                <tbody>@foreach($edpTotals as $edp => $t)<tr><td>{{ $edp }}</td><td class="text-right">{{ $t['count'] }}</td><td class="text-right">{{ Format::inr($t['payable']) }}</td><td class="text-right">{{ Format::inr($t['net']) }}</td></tr>@endforeach</tbody>
            </table>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <form id="treasuryResult" method="POST" action="{{ route('division.advices.treasury', $adviceNo) }}" class="space-y-3 rounded-lg border border-emerald-100 bg-white p-5">
                @csrf @method('PUT')
                <h2 class="text-base font-semibold text-slate-950">Treasury details (applies to all vouchers)</h2>
                <p class="text-sm text-slate-600">Record the result received from the treasury. This updates every voucher in advice {{ $adviceNo }}.</p>

                <div><label class="form-label" for="treasury_status">Treasury status *</label><select id="treasury_status" name="treasury_status" required class="form-select">@foreach(['Approved', 'Query', 'Pending'] as $s)<option @selected(old('treasury_status', $first->treasury_status ?? 'Pending') === $s)>{{ $s }}</option>@endforeach</select></div>
                <p id="treasuryHint" class="text-sm font-semibold text-amber-800" aria-live="polite"></p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="form-label" for="treasury_voucher_no">Treasury voucher no.</label><input id="treasury_voucher_no" name="treasury_voucher_no" class="form-input" value="{{ old('treasury_voucher_no', $first->treasury_voucher_no) }}"></div>
                    <div><label class="form-label" for="treasury_approval_date">Approval date</label><input type="date" id="treasury_approval_date" name="treasury_approval_date" class="form-input" value="{{ old('treasury_approval_date', $d($first->treasury_approval_date)) }}"></div>
                    <div><label class="form-label" for="treasury_return_date">Returned on (Query)</label><input type="date" id="treasury_return_date" name="treasury_return_date" class="form-input" value="{{ old('treasury_return_date', $d($first->treasury_return_date)) }}"></div>
                    <div><label class="form-label" for="treasury_return_reason">Reason of return (Query)</label><input id="treasury_return_reason" name="treasury_return_reason" class="form-input" value="{{ old('treasury_return_reason', $first->treasury_return_reason) }}"></div>
                    <div><label class="form-label" for="epayment_code">ePayment code</label><input id="epayment_code" name="epayment_code" class="form-input" value="{{ old('epayment_code', $first->epayment_code) }}"></div>
                    <div class="sm:col-span-2"><label class="form-label" for="utr_no">UTR no.</label><input id="utr_no" name="utr_no" class="form-input" value="{{ old('utr_no', $first->utr_no) }}"></div>
                </div>
                <button class="primary-button" type="submit">Save treasury details</button>
            </form>
            <script>
                (() => {
                    const form = document.getElementById('treasuryResult');
                    const status = form.elements.treasury_status;
                    const updateResult = () => {
                        const approved = status.value === 'Approved';
                        const query = status.value === 'Query';
                        for (const name of ['treasury_voucher_no', 'treasury_approval_date', 'epayment_code', 'utr_no', 'treasury_return_date', 'treasury_return_reason']) {
                            const field = form.elements[name];
                            const relevant = name.startsWith('treasury_return_') ? query : approved;
                            field.parentElement.hidden = !relevant;
                            field.disabled = !relevant;
                            field.required = relevant && name.startsWith('treasury_');
                        }
                        document.getElementById('treasuryHint').textContent = approved
                            ? 'Enter the treasury voucher number and approval date. This clears any previous query.'
                            : query ? 'Enter the return date and reason. This clears approval and payment details.'
                            : 'Saving Pending clears previous approval, payment and return details.';
                    };
                    status.addEventListener('change', updateResult);
                    updateResult();
                })();
            </script>

            <div class="space-y-5">
                <form method="POST" action="{{ route('division.advices.gst', $adviceNo) }}" class="space-y-3 rounded-lg border border-emerald-100 bg-white p-5">
                    @csrf @method('PUT')
                    <h2 class="text-base font-semibold text-slate-950">GST challan no.</h2>
                    <input aria-label="GST challan number" name="gst_challan_no" class="form-input" value="{{ old('gst_challan_no', $first->gst_challan_no) }}"><button class="primary-button" type="submit">Save GST challan</button>
                </form>
                <form method="POST" action="{{ route('division.advices.numbers', $adviceNo) }}" class="space-y-3 rounded-lg border border-emerald-100 bg-white p-5">
                    @csrf @method('PUT')
                    <h2 class="text-base font-semibold text-slate-950">Change date / bill register / order no.</h2>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div><label class="form-label" for="advice_date">Advice date *</label><input type="date" id="advice_date" name="advice_date" class="form-input" value="{{ old('advice_date', $d($first->advice_date)) }}" required></div>
                        <div><label class="form-label" for="bill_register_no">Bill register no. *</label><input id="bill_register_no" name="bill_register_no" class="form-input" value="{{ old('bill_register_no', $first->bill_register_no) }}" required></div>
                        <div><label class="form-label" for="bill_order_outward_no">Order outward no.</label><input id="bill_order_outward_no" name="bill_order_outward_no" class="form-input" value="{{ old('bill_order_outward_no', $first->bill_order_outward_no) }}"></div>
                    </div>
                    <button class="primary-button" type="submit">Save advice details</button>
                </form>
                <div class="flex flex-wrap gap-3 rounded-lg border border-emerald-100 bg-white p-5">
                    <form method="POST" action="{{ route('division.advices.final', $adviceNo) }}">@csrf<button class="secondary-button" type="submit">Assign final voucher nos. for the month ({{ $vouchers->whereNull('voucher_no_final')->count() }} missing here)</button></form>
                    @unless($locked)
                        <form method="POST" action="{{ route('division.advices.destroy', $adviceNo) }}" onsubmit="return confirm('Delete advice {{ $adviceNo }}? Its vouchers become pending again.')">@csrf @method('DELETE')<button class="secondary-button border-red-200 bg-red-50 text-red-700" type="submit">Delete advice</button></form>
                    @else
                        <span class="self-center text-xs text-slate-500">Approved by the treasury - cannot be deleted.</span>
                    @endunless
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-emerald-100 bg-white">
            <table class="data-table compact-data-table min-w-[60rem]">
                <thead><tr><th>Range</th><th>Type</th><th>Sr.</th><th>Budget</th><th>Party</th><th>Final no.</th><th class="text-right">Payable</th><th class="text-right">Net</th><th></th></tr></thead>
                <tbody>@foreach($vouchers as $v)<tr><td>{{ $v->range?->name }}</td><td>{{ $v->entry_type }}</td><td>{{ $v->serial_number }}</td><td>{{ $v->budget_code }}</td><td class="max-w-[18rem] truncate">{{ $v->party_name }}</td><td>{{ $v->voucher_no_final ?? '-' }}</td><td class="text-right">{{ Format::inr($v->payable_total_amount) }}</td><td class="text-right">{{ Format::inr($v->net_amount) }}</td><td><a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('vouchers.show', $v) }}">View</a></td></tr>@endforeach</tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
