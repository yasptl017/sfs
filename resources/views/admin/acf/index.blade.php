<x-layouts.admin title="Verify vouchers | Forest Inventory" heading="Voucher verification" subheading="Vouchers of the ranges assigned to you - {{ $pending }} waiting">
    <div class="space-y-4">
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <form method="GET" class="flex flex-wrap items-end gap-2 rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
            <select name="status" aria-label="Verification status" class="form-select">@foreach(['pending' => 'Waiting for verification', 'approved' => 'Verified', 'rejected' => 'Rejected'] as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select>
            <select name="range_id" aria-label="Range" class="form-select"><option value="">All my ranges</option>@foreach($ranges as $r)<option value="{{ $r->id }}" @selected((string) request('range_id') === (string) $r->id)>{{ $r->name }}</option>@endforeach</select>
            <input name="q" aria-label="Search party, bill no. or voucher code" value="{{ request('q') }}" class="form-input" placeholder="Party, bill no. or voucher code"><button class="secondary-button" type="submit">Filter</button>
        </form>
        <form method="POST" action="{{ route('acf.approve') }}">@csrf
            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm"><table class="data-table compact-data-table"><thead><tr><th></th><th>Range</th><th>Sr.</th><th>Type</th><th>Party</th><th>Bill no.</th><th class="text-right">Payable</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse($vouchers as $v)
                    <tr><td>@if($status === 'pending')<input type="checkbox" name="ids[]" value="{{ $v->id }}" aria-label="Select {{ $v->range?->name }} {{ $v->entry_type }} Sr. {{ $v->serial_number }}">@endif</td><td>{{ $v->range?->name }}</td><td>{{ $v->serial_number }}</td><td>{{ $v->entry_type }}</td><td>{{ $v->party_name }}</td><td>{{ $v->bill_no }}</td>
                        <td class="text-right">{{ \App\Support\Format::inr($v->payable_total_amount) }}</td>
                        <td>{{ $v->rejected_reason ? 'Rejected: '.$v->rejected_reason : ($v->approved_by_acf ? 'Verified '.substr($v->approved_by_acf, 0, 10) : 'Waiting') }}</td>
                        <td class="whitespace-nowrap"><a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('vouchers.show', $v) }}">View</a>
                            @if($status === 'pending')<button class="secondary-button min-h-7 px-2 py-0.5 text-[11px] text-red-700" type="submit" formaction="{{ route('acf.reject', $v) }}" onclick="var r=prompt('Reason for rejecting this voucher?'); if(!r){return false} this.form.insertAdjacentHTML('beforeend','<input type=hidden name=reason value=\''+r.replace(/'/g,'&#39;')+'\'>')">Reject</button>@endif</td></tr>
                @empty<tr><td colspan="9" class="text-center">Nothing here.</td></tr>@endforelse
            </tbody></table></div>
            @if($status === 'pending' && $vouchers->count())<div class="mt-3"><button class="primary-button" type="submit">Verify ticked vouchers</button></div>@endif
        </form>
        {{ $vouchers->links() }}
    </div>
</x-layouts.admin>
