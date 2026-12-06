<x-layouts.admin title="Summary entries | Forest Inventory" heading="Summary entries" subheading="Manual monthly figures of the Circle requirement summary">
    <div class="space-y-4">
        <p class="text-sm text-slate-600"><a class="text-emerald-700 underline" href="{{ route('reports.summary', ['month' => $month]) }}">&larr; Summary report</a> &middot; Type only what differs from the system for the month: a change in pending vouchers, a change in requirement (both in rupees, + or -) and a remark. Empty rows are not stored.</p>
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        <form method="GET" class="flex items-end gap-3"><div><label class="form-label" for="month">Month</label><select id="month" name="month" class="form-select" onchange="this.form.submit()">@foreach($months as $m)<option @selected($m === $month)>{{ $m }}</option>@endforeach</select></div></form>
        <form method="POST" action="{{ route('reports.summary.entries.save', ['month' => $month]) }}" class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            @csrf
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr><th>Budget code</th><th>Scheme</th><th>Class</th><th>Change in pending vouchers</th><th>Change in requirement</th><th>Remarks</th></tr></thead><tbody>
                @foreach($codes as $b)
                    @php($e = $ent[$b->budget_code] ?? null)
                    <tr><td>{{ $b->budget_code }}</td><td class="max-w-[18rem] truncate">{{ $b->scheme }}</td><td>{{ $b->object_class }}</td>
                        <td><input class="form-input min-h-8 py-1 text-right" type="number" step="0.01" name="rows[{{ $b->budget_code }}][change_in_pending_vouchers]" value="{{ $e && (float) $e->change_in_pending_vouchers != 0 ? $e->change_in_pending_vouchers : '' }}"></td>
                        <td><input class="form-input min-h-8 py-1 text-right" type="number" step="0.01" name="rows[{{ $b->budget_code }}][change_in_requirement]" value="{{ $e && (float) $e->change_in_requirement != 0 ? $e->change_in_requirement : '' }}"></td>
                        <td><input class="form-input min-h-8 py-1" name="rows[{{ $b->budget_code }}][remarks]" value="{{ $e->remarks ?? '' }}"></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="border-t border-emerald-100 p-4"><button class="primary-button" type="submit">Save {{ $month }} entries</button></div>
        </form>
    </div>
</x-layouts.admin>
