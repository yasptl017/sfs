<x-layouts.admin :title="$title.' | Forest Inventory'" :heading="$title" subheading="Live report">
    <div class="space-y-4">
        <p class="text-sm text-slate-600"><a class="text-emerald-700 underline" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a> &middot; {{ $definition }}</p>
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-lg border border-emerald-100 bg-white p-4 shadow-sm">
            @if($report === 'modelwise')
                <div><label class="form-label" for="month">Month</label><select id="month" name="month" class="form-select">@foreach($months as $m)<option @selected(request('month', \App\Support\ExpenditureReport::latestApprovedMonth(\App\Support\CurrentFinancialYear::id())) === $m)>{{ $m }}</option>@endforeach</select></div>
                <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="pending" value="1" @checked(request()->boolean('pending'))> Pending only</label>
            @elseif(in_array($report, ['circlehistory', 'rangehistory']))
                <div><label class="form-label" for="cond">Date</label><select id="cond" name="cond" class="form-select">@foreach(['all' => 'Any date', 'before' => 'Before', 'after' => 'After', 'between' => 'Between', 'exact' => 'On'] as $k => $l)<option value="{{ $k }}" @selected($cond[0] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div><label class="form-label" for="date">Date</label><input id="date" type="date" name="date" value="{{ $cond[1] }}" class="form-input"></div>
                <div><label class="form-label" for="date2">and (between only)</label><input id="date2" type="date" name="date2" value="{{ $cond[2] }}" class="form-input"></div>
            @elseif($report !== 'schemerange')
                <div><label class="form-label" for="q">Search</label><input id="q" type="search" name="q" value="{{ request('q') }}" class="form-input"></div>
            @endif
            <button class="primary-button" type="submit">Show</button>
            <span class="ml-auto flex gap-2 text-sm">
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a>
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}">Print / PDF</a>
            </span>
        </form>
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-3 text-sm text-slate-600">{{ number_format($count) }} rows @if($count > count($rows)) - first {{ count($rows) }} shown, export for all @endif</div>
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr>@foreach($columns as $c)<th class="{{ in_array($c[2] ?? '', ['money', 'number']) ? 'text-right' : '' }}">{{ $c[0] }}</th>@endforeach</tr></thead><tbody>
                @forelse($rows as $r)
                    <tr>@foreach($columns as $c)
                        @php($v = $r[$c[1]] ?? null)
                        <td class="{{ in_array($c[2] ?? '', ['money', 'number']) ? 'text-right' : '' }}">@if(($c[2] ?? '') === 'money' && $v !== null && $v !== ''){{ \App\Support\Format::inr($v) }}@elseif(($c[2] ?? '') === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@elseif(($c[2] ?? '') === 'number' && is_numeric($v)){{ rtrim(rtrim(number_format((float) $v, 3), '0'), '.') }}@else{{ $v }}@endif</td>
                    @endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}" class="text-center text-slate-500">No data.</td></tr>
                @endforelse
            </tbody>
            @if($totals && $sum)<tfoot><tr class="grand-total-row">@foreach($columns as $i => $c)<td class="text-right">@if($i === 0)Total @endif @isset($sum[$i]){{ \App\Support\Format::inr($sum[$i]) }}@endisset</td>@endforeach</tr></tfoot>@endif
            </table></div>
        </div>
    </div>
</x-layouts.admin>
