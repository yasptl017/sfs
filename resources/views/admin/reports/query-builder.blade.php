@php
    $activeFilterCount = collect($filters)->filter(fn ($filter) => filled($filter['col'] ?? null) && filled($filter['val'] ?? null))->count();
    $activeFilterCount += filled($order) ? 1 : 0;
@endphp
<x-layouts.admin title="Query builder | Forest Inventory" heading="Query builder" subheading="Build a focused voucher report from the fields you need">
    <div class="space-y-5">
        <p class="max-w-5xl text-sm leading-6 text-slate-600"><a class="font-semibold text-emerald-700 underline underline-offset-2" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a><span class="mx-2 text-slate-300">/</span>Search this financial year's vouchers, choose columns, and export the complete result set.</p>
        @foreach($errors as $e)
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $e }}</div>
        @endforeach

        <form method="GET" class="space-y-3" aria-label="Voucher query builder">
            <details class="group overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-4 py-3.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                    <span>
                        <span class="block font-semibold text-slate-900">Build your query</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Up to three conditions, sort order and visible columns.</span>
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                        {{ $activeFilterCount ? $activeFilterCount.' active' : 'No filters' }}
                        <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    </span>
                </summary>
                <div class="space-y-4 border-t border-slate-100 bg-slate-50/70 p-4">
                    <section class="space-y-3" aria-label="Voucher filters">
                        @foreach($filters as $i => $f)
                            <fieldset class="min-w-0 rounded-lg border border-slate-200 bg-white p-3">
                                <legend class="px-1 text-sm font-semibold text-slate-800">Filter {{ $i + 1 }}</legend>
                                <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="min-w-0">
                                        <label class="form-label" for="filter-{{ $i }}-column">Field</label>
                                        <select id="filter-{{ $i }}-column" name="f[{{ $i }}][col]" class="form-select w-full">
                                            <option value="">Choose a field...</option>
                                            @foreach($all as $k => $c)
                                                <option value="{{ $k }}" @selected(($f['col'] ?? '') === $k)>{{ $c[0] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="min-w-0">
                                        <label class="form-label" for="filter-{{ $i }}-operator">Condition</label>
                                        <select id="filter-{{ $i }}-operator" name="f[{{ $i }}][op]" class="form-select w-full">
                                            @foreach($operators as $op)
                                                <option value="{{ $op }}" @selected(($f['op'] ?? '=') === $op)>{{ $op }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="min-w-0">
                                        <label class="form-label" for="filter-{{ $i }}-value">Value</label>
                                        <input id="filter-{{ $i }}-value" name="f[{{ $i }}][val]" value="{{ $f['val'] ?? '' }}" class="form-input w-full" placeholder="Enter a value">
                                    </div>
                                    <div class="min-w-0">
                                        <label class="form-label" for="filter-{{ $i }}-value2">To value <span class="font-normal text-slate-500">(Between only)</span></label>
                                        <input id="filter-{{ $i }}-value2" name="f[{{ $i }}][val2]" value="{{ $f['val2'] ?? '' }}" class="form-input w-full" placeholder="Optional upper limit">
                                    </div>
                                </div>
                            </fieldset>
                        @endforeach
                    </section>

                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
                            <input type="hidden" name="excl" value="0">
                            <label class="flex min-h-11 items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700">
                                <input type="checkbox" name="excl" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" @checked($exclude)>
                                Exclude rejected vouchers
                            </label>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="form-label" for="order">Order by</label>
                                <select id="order" name="order" class="form-select w-full">
                                    <option value="">Default order</option>
                                    @foreach($all as $k => $c)
                                        <option value="{{ $k }}" @selected($order === $k)>{{ $c[0] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="dir">Direction</label>
                                <select id="dir" name="dir" class="form-select w-full">
                                    <option value="asc" @selected($dir === 'asc')>Ascending</option>
                                    <option value="desc" @selected($dir === 'desc')>Descending</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <details class="rounded-lg border border-slate-200 bg-white px-3 py-2.5" @if(request()->has('cols')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-emerald-800">Choose columns <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs">{{ count($cols) }} selected</span></summary>
                        <div class="mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach($all as $k => $c)
                                <label class="flex min-h-9 items-start gap-2 rounded-md px-2 py-1.5 text-sm text-slate-700 hover:bg-emerald-50">
                                    <input type="checkbox" name="cols[]" value="{{ $k }}" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" @checked(in_array($k, $cols, true))>
                                    <span>{{ $c[0] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </details>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                        <button class="primary-button" type="submit">Run report</button>
                        <a class="text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-emerald-800" href="{{ route('reports.query-builder') }}">Clear all filters</a>
                    </div>
                </div>
            </details>

            <div role="group" aria-label="Export report" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-sm">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Export all matching vouchers</span>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="xlsx">Excel</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="csv">CSV</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="pdf">Print / PDF</button>
            </div>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold text-slate-900">Report results</h2>
                <span class="text-sm text-slate-500">{{ number_format($page->total()) }} vouchers <span class="text-slate-400">· page {{ $page->currentPage() }} of {{ $page->lastPage() }}</span></span>
            </div>
            @if($page->count() === 0)
                <div class="px-6 py-10 text-center" role="status">
                    <h3 class="font-semibold text-slate-900">No matching vouchers</h3>
                    <p class="mt-1 text-sm text-slate-600">Adjust your query or clear the filters to see available vouchers.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table compact-data-table">
                        <caption class="sr-only">Voucher query results</caption>
                        <thead><tr>@foreach($columns as $c)<th scope="col" class="{{ in_array($c[2], ['money', 'number']) ? 'text-right' : '' }}">{{ $c[0] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach($page as $r)
                                <tr>@foreach($columns as $c)
                                    @php($v = $r->{$c[1]} ?? null)
                                    <td class="{{ in_array($c[2], ['money', 'number']) ? 'text-right whitespace-nowrap' : '' }}">@if($c[2] === 'money' && $v !== null){{ \App\Support\Format::inr($v) }}@elseif($c[2] === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@else{{ $v }}@endif</td>
                                @endforeach</tr>
                            @endforeach
                        </tbody>
                        @if($totals)
                            <tfoot><tr class="grand-total-row">@foreach($columns as $i => $c)<td class="text-right whitespace-nowrap">@if(array_key_exists($c[1], $totals)){{ \App\Support\Format::inr($totals[$c[1]]) }}@elseif($i === 0)Total (all rows)@endif</td>@endforeach</tr></tfoot>
                        @endif
                    </table>
                </div>
                <div class="border-t border-slate-100 p-3">{{ $page->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.admin>
