<x-layouts.admin title="Query builder | Forest Inventory" heading="Query builder" subheading="Pick columns, up to three filters and an order">
    <div class="space-y-4">
        <p class="text-sm text-slate-600"><a class="text-emerald-700 underline" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a> &middot; Searches the year's vouchers (with their budget code details). Totals are shown for the money columns you pick.</p>
        @foreach($errors as $e)<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">{{ $e }}</div>@endforeach
        <form method="GET" class="space-y-4 rounded-lg border border-emerald-100 bg-white p-4 shadow-sm">
            <div class="space-y-2">
                @foreach($filters as $i => $f)
                    <div class="flex flex-wrap items-end gap-2">
                        <div><label class="form-label">Filter {{ $i + 1 }}</label><select name="f[{{ $i }}][col]" class="form-select"><option value="">-</option>@foreach($all as $k => $c)<option value="{{ $k }}" @selected(($f['col'] ?? '') === $k)>{{ $c[0] }}</option>@endforeach</select></div>
                        <div><select name="f[{{ $i }}][op]" class="form-select">@foreach($operators as $op)<option @selected(($f['op'] ?? '=') === $op)>{{ $op }}</option>@endforeach</select></div>
                        <div><input name="f[{{ $i }}][val]" value="{{ $f['val'] ?? '' }}" class="form-input" placeholder="value"></div>
                        <div><input name="f[{{ $i }}][val2]" value="{{ $f['val2'] ?? '' }}" class="form-input" placeholder="to (between)"></div>
                    </div>
                @endforeach
                <div><input type="hidden" name="excl" value="0"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="excl" value="1" @checked($exclude)> Exclude rejected vouchers</label></div>
                <div class="flex items-end gap-2"><div><label class="form-label">Order by</label><select name="order" class="form-select"><option value="">Range, entry type, sr</option>@foreach($all as $k => $c)<option value="{{ $k }}" @selected($order === $k)>{{ $c[0] }}</option>@endforeach</select></div>
                    <div><select name="dir" class="form-select"><option value="asc" @selected($dir === 'asc')>ASC</option><option value="desc" @selected($dir === 'desc')>DESC</option></select></div></div>
            </div>
            <details @if(request()->has('cols')) open @endif><summary class="cursor-pointer text-sm font-semibold text-emerald-800">Columns ({{ count($cols) }} chosen)</summary>
                <div class="mt-2 grid gap-1 sm:grid-cols-3 lg:grid-cols-5">@foreach($all as $k => $c)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="cols[]" value="{{ $k }}" @checked(in_array($k, $cols, true))> {{ $c[0] }}</label>@endforeach</div></details>
            <div class="flex items-center gap-2"><button class="primary-button" type="submit">Run</button>
                <span class="ml-auto flex gap-2 text-sm">
                    <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a>
                    <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
                    <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}">Print / PDF</a>
                </span></div>
        </form>
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-3 text-sm text-slate-600">{{ number_format($page->total()) }} rows - page {{ $page->currentPage() }} of {{ $page->lastPage() }}</div>
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr>@foreach($columns as $c)<th class="{{ in_array($c[2], ['money', 'number']) ? 'text-right' : '' }}">{{ $c[0] }}</th>@endforeach</tr></thead><tbody>
                @forelse($page as $r)
                    <tr>@foreach($columns as $c)@php($v = $r->{$c[1]} ?? null)<td class="{{ in_array($c[2], ['money', 'number']) ? 'text-right whitespace-nowrap' : '' }}">@if($c[2] === 'money' && $v !== null){{ \App\Support\Format::inr($v) }}@elseif($c[2] === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@else{{ $v }}@endif</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}" class="text-center text-slate-500">No rows.</td></tr>
                @endforelse
            </tbody>
            @if($totals)<tfoot><tr class="grand-total-row">@foreach($columns as $i => $c)<td class="text-right whitespace-nowrap">@if(array_key_exists($c[1], $totals)){{ \App\Support\Format::inr($totals[$c[1]]) }}@elseif($i === 0)Total (all rows)@endif</td>@endforeach</tr></tfoot>@endif
            </table></div>
            <div class="p-3">{{ $page->links() }}</div>
        </div>
    </div>
</x-layouts.admin>
