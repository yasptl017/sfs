@php
    $hasFilters = $report !== 'schemerange';
    $activeFilterCount = 0;
    if ($report === 'modelwise') {
        $defaultMonth = \App\Support\ExpenditureReport::latestApprovedMonth(\App\Support\CurrentFinancialYear::id());
        $activeFilterCount += request('month', $defaultMonth) !== $defaultMonth ? 1 : 0;
        $activeFilterCount += request()->boolean('pending') ? 1 : 0;
    } elseif (in_array($report, ['circlehistory', 'rangehistory'], true)) {
        $activeFilterCount = $cond[0] === 'all' ? 0 : 1;
    } elseif ($hasFilters && trim((string) request('q', '')) !== '') {
        $activeFilterCount = 1;
    }
    $shownCount = count($rows);
@endphp
<x-layouts.admin :title="$title.' | Forest Inventory'" :heading="$title" subheading="Live report">
    <div class="space-y-5">
        <p class="max-w-5xl text-sm leading-6 text-slate-600"><a class="font-semibold text-emerald-700 underline underline-offset-2" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a><span class="mx-2 text-slate-300">/</span>{{ $definition }}</p>
        <form method="GET" class="space-y-3" aria-label="Report filters and exports">
            @if($hasFilters)
                <details class="group overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-4 py-3.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        <span>
                            <span class="block font-semibold text-slate-900">Filters &amp; report settings</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Refine the report, then apply or export your current selections.</span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                            {{ $activeFilterCount ? $activeFilterCount.' active' : 'Default view' }}
                            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </span>
                    </summary>
                    <div class="border-t border-slate-100 bg-slate-50/70 p-4">
                        <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @if($report === 'modelwise')
                                <div>
                                    <label class="form-label" for="month">Month</label>
                                    <select id="month" name="month" class="form-select w-full">
                                        @foreach($months as $m)
                                            <option value="{{ $m }}" @selected(request('month', $defaultMonth) === $m)>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label class="flex min-h-11 items-center gap-3 self-end rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700">
                                    <input type="checkbox" name="pending" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" @checked(request()->boolean('pending'))>
                                    Pending only
                                </label>
                            @elseif(in_array($report, ['circlehistory', 'rangehistory'], true))
                                <div>
                                    <label class="form-label" for="cond">Date condition</label>
                                    <select id="cond" name="cond" class="form-select w-full">
                                        @foreach(['all' => 'Any date', 'before' => 'Before', 'after' => 'After', 'between' => 'Between', 'exact' => 'On'] as $k => $l)
                                            <option value="{{ $k }}" @selected($cond[0] === $k)>{{ $l }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label" for="date">Date</label>
                                    <input id="date" type="date" name="date" value="{{ $cond[1] }}" class="form-input w-full">
                                </div>
                                <div>
                                    <label class="form-label" for="date2">End date (Between only)</label>
                                    <input id="date2" type="date" name="date2" value="{{ $cond[2] }}" class="form-input w-full">
                                </div>
                            @else
                                <div>
                                    <label class="form-label" for="q">Search report rows</label>
                                    <input id="q" type="search" name="q" value="{{ request('q') }}" class="form-input w-full" placeholder="Enter a search term">
                                </div>
                            @endif
                        </div>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                            <button class="primary-button" type="submit">Apply filters</button>
                            <a class="text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-emerald-800" href="{{ route('reports.live.show', $report) }}">Clear filters</a>
                        </div>
                    </div>
                </details>
            @endif
            <div role="group" aria-label="Export report" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-sm">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Export current results</span>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="xlsx">Excel</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="csv">CSV</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="pdf">Print / PDF</button>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold text-slate-900">Report results</h2>
                <span class="text-sm text-slate-500">
                    {{ number_format($count) }} total rows
                    @if($count > $shownCount) <span class="text-slate-400">· first {{ number_format($shownCount) }} shown; export for all</span> @endif
                </span>
            </div>
            @if($shownCount === 0)
                <div class="px-6 py-10 text-center" role="status">
                    <h3 class="font-semibold text-slate-900">No matching results</h3>
                    <p class="mt-1 text-sm text-slate-600">Try adjusting your filters or clear them to see the full report.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table compact-data-table">
                        <caption class="sr-only">{{ $title }} results</caption>
                        <thead><tr>@foreach($columns as $c)<th scope="col" class="{{ in_array($c[2] ?? '', ['money', 'number']) ? 'text-right' : '' }}">{{ $c[0] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach($rows as $r)
                                <tr>@foreach($columns as $c)
                                    @php($v = $r[$c[1]] ?? null)
                                    <td class="{{ in_array($c[2] ?? '', ['money', 'number']) ? 'text-right whitespace-nowrap' : '' }}">@if(($c[2] ?? '') === 'money' && $v !== null && $v !== ''){{ \App\Support\Format::inr($v) }}@elseif(($c[2] ?? '') === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@elseif(($c[2] ?? '') === 'number' && is_numeric($v)){{ rtrim(rtrim(number_format((float) $v, 3), '0'), '.') }}@else{{ $v }}@endif</td>
                                @endforeach</tr>
                            @endforeach
                        </tbody>
                        @if($totals && $sum)
                            <tfoot><tr class="grand-total-row">@foreach($columns as $i => $c)<td class="text-right">@if($i === 0)Total @endif @isset($sum[$i]){{ \App\Support\Format::inr($sum[$i]) }}@endisset</td>@endforeach</tr></tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
