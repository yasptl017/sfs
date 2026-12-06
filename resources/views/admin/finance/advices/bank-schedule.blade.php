@php use App\Support\Format; @endphp
<x-layouts.admin title="Bank schedules {{ $adviceNo }} | Forest Inventory" heading="Bank schedules - advice {{ $adviceNo }}" subheading="Payments grouped by the party's bank; cheque numbers per group">
    <div class="space-y-5">
        <a class="secondary-button" href="{{ route('division.advices.show', $adviceNo) }}">&larr; Advice {{ $adviceNo }}</a>
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <form method="POST" action="{{ route('division.office-order-settings.save') }}" class="space-y-3 rounded-lg border border-emerald-100 bg-white p-5">
            @csrf @method('PUT')
            <h2 class="text-base font-semibold text-slate-950">Remitter and accountant (printed on every schedule)</h2>
            <div class="grid gap-3 md:grid-cols-5">
                <div><label class="form-label">Remitter account no.</label><input name="remitter_account_no" class="form-input" maxlength="30" value="{{ old('remitter_account_no', $settings->remitter_account_no) }}"></div>
                <div><label class="form-label">Remitter bank</label><input name="remitter_bank_name" class="form-input" value="{{ old('remitter_bank_name', $settings->remitter_bank_name) }}"></div>
                <div><label class="form-label">Branch</label><input name="remitter_branch_name" class="form-input" value="{{ old('remitter_branch_name', $settings->remitter_branch_name) }}"></div>
                <div><label class="form-label">Accountant name</label><input name="accountant_name" class="form-input" value="{{ old('accountant_name', $settings->accountant_name) }}"></div>
                <div><label class="form-label">Accountant mobile (10 digits)</label><input name="accountant_mobile" class="form-input" maxlength="10" value="{{ old('accountant_mobile', $settings->accountant_mobile) }}"></div>
            </div>
            <button class="primary-button" type="submit">Save</button>
        </form>

        @foreach($groups as $key => $rows)
            <div class="rounded-lg border border-emerald-100 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-950">{{ $labels[$key] }} <span class="text-sm font-normal text-slate-500">- {{ $rows->count() }} payment(s), net {{ Format::inr($rows->sum('net_amount')) }}</span></h2>
                    @if($rows->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2">
                            @if(in_array($key, $chequeGroups, true))
                                <form method="POST" action="{{ route('division.advices.bank-schedule.assign', [$adviceNo, $key]) }}" class="flex items-center gap-2">@csrf
                                    <input name="start_no" type="number" min="1" class="form-input w-36" placeholder="First cheque no." required>
                                    <input name="cheque_date" type="date" class="form-input w-40" value="{{ now()->toDateString() }}" title="Cheque date">
                                    <button class="secondary-button" type="submit">Assign cheque nos. ({{ $rows->whereNull('cheque_no')->count() }} missing)</button>
                                </form>
                            @endif
                            <a class="primary-button" target="_blank" href="{{ route('division.advices.bank-schedule.print', [$adviceNo, $key]) }}">Print</a>
                            <a class="secondary-button" href="{{ route('division.advices.bank-schedule.print', [$adviceNo, $key, 'export' => 'xlsx']) }}">Excel</a>
                            <a class="secondary-button" href="{{ route('division.advices.bank-schedule.print', [$adviceNo, $key, 'export' => 'csv']) }}">CSV</a>
                        </div>
                    @endif
                </div>
                @if($rows->isNotEmpty())
                    <div class="mt-3 overflow-x-auto"><table class="data-table compact-data-table">
                        <thead><tr><th>Range</th><th>Party</th><th>Bank</th><th>IFSC</th><th>Account no.</th><th>Cheque no.</th><th class="text-right">Net</th></tr></thead>
                        <tbody>@foreach($rows as $v)<tr><td>{{ $v->range?->name }}</td><td class="max-w-[18rem] truncate">{{ $v->party_name }}</td><td>{{ $v->bank_name }}</td><td>{{ $v->ifsc }}</td><td>{{ $v->account_no }}</td><td>{{ $v->cheque_no }}</td><td class="text-right">{{ Format::inr($v->net_amount) }}</td></tr>@endforeach</tbody>
                    </table></div>
                @endif
            </div>
        @endforeach
    </div>
</x-layouts.admin>
