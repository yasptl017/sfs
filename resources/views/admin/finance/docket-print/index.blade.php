<x-layouts.admin title="Docket Prints | Forest Inventory" heading="Docket Prints" subheading="Form No. 32 vouchers, Detail Abstract and Bank Abstract of a docket">
    <div class="space-y-5">
        @if($offices->count() > 1)
            <form method="GET" action="{{ route('finance.docket-print.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="office" class="text-sm font-semibold">Office</label>
                <select id="office" name="office" class="form-input max-w-xs" onchange="this.form.submit()">
                    @foreach($offices as $o)<option value="{{ $o->id }}" @selected($o->id === $office->id)>{{ $o->name }}</option>@endforeach
                </select>
                <noscript><button class="secondary-button">Show</button></noscript>
            </form>
        @endif

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-600">
                    <tr><th class="p-3">Month</th><th class="p-3">Docket No.</th><th class="p-3 text-right">Vouchers</th><th class="p-3 text-right">Amount (₹)</th><th class="p-3 text-right">Net (₹)</th><th class="p-3">Print</th></tr>
                </thead>
                <tbody>
                    @forelse($batches as $b)
                        @php($query = ['office' => $office->id, 'month' => $b->entry_month, 'docket_no' => $b->docket_no])
                        <tr class="border-t border-slate-100">
                            <td class="p-3 font-semibold">{{ $b->entry_month }}</td>
                            <td class="p-3 font-semibold">{{ $b->docket_no }}</td>
                            <td class="p-3 text-right">{{ $b->vouchers }}</td>
                            <td class="p-3 text-right">{{ \App\Support\Format::inr($b->gross) }}</td>
                            <td class="p-3 text-right">{{ \App\Support\Format::inr($b->net) }}</td>
                            <td class="p-3">
                                <div class="flex flex-wrap gap-2">
                                    <a class="secondary-button min-h-8 px-3 py-1 text-xs" target="_blank" href="{{ route('finance.docket-print.print', ['doc' => 'form32'] + $query) }}">Form 32 vouchers</a>
                                    <a class="secondary-button min-h-8 px-3 py-1 text-xs" target="_blank" href="{{ route('finance.docket-print.print', ['doc' => 'detail'] + $query) }}">Detail Abstract</a>
                                    <a class="secondary-button min-h-8 px-3 py-1 text-xs" target="_blank" href="{{ route('finance.docket-print.print', ['doc' => 'bank'] + $query) }}">Bank Abstract</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-500">No voucher of this office has a month and docket number in the selected financial year.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
