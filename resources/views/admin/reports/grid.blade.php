<x-layouts.admin :title="$spec['title'].' | Forest Inventory'" :heading="$spec['title']" subheading="Live report">
    @php
        $filters = $spec['filters'] ?? [];
        $activeFilterCount = collect($filters)->filter(function ($filter) {
            $value = request($filter['name']);
            if ($filter['type'] === 'multi') {
                return count((array) $value) > 0;
            }
            if ($filter['type'] === 'check') {
                return request()->boolean($filter['name']);
            }

            return $value !== null && (string) $value !== (string) ($filter['default'] ?? '');
        })->count();
        $resultCount = $spec['resultCount'] ?? count($spec['rows']);
    @endphp
    <div class="space-y-5">
        <p class="max-w-5xl text-sm leading-6 text-slate-600"><a class="font-semibold text-emerald-700 underline underline-offset-2" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a><span class="mx-2 text-slate-300">/</span>{{ $spec['definition'] }}</p>
        @if(!empty($spec['tabs']))
            <div class="flex gap-2 border-b border-emerald-100">@foreach($spec['tabs'] as $k => $l)<a class="px-4 py-2 text-sm font-semibold {{ $spec['tab'] === $k ? 'border-b-2 border-emerald-700 text-emerald-800' : 'text-slate-500' }}" href="{{ request()->fullUrlWithQuery(['tab' => $k]) }}">{{ $l }}</a>@endforeach</div>
        @endif
        <form method="GET" class="space-y-3" aria-label="Report filters and exports">
            @if(!empty($spec['tab']))<input type="hidden" name="tab" value="{{ $spec['tab'] }}">@endif
            @if($filters)
                <details class="group overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-4 py-3.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                        <span>
                            <span class="block font-semibold text-slate-900">Filters &amp; report settings</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Choose the measure, period and optional breakdowns.</span>
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                            {{ $activeFilterCount ? $activeFilterCount.' active' : 'Default view' }}
                            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </span>
                    </summary>
                    <div class="border-t border-slate-100 bg-slate-50/70 p-4">
                        <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach($filters as $f)
                                @php($val = request($f['name'], $f['default'] ?? ''))
                                @if($f['type'] === 'check')
                                    <label class="flex min-h-11 items-center gap-3 self-end rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700">
                                        <input type="checkbox" name="{{ $f['name'] }}" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" @checked(request()->boolean($f['name']))>
                                        {{ $f['label'] }}
                                    </label>
                                @elseif($f['type'] === 'multi')
                                    <div class="min-w-0">
                                        <label class="form-label" for="report-filter-{{ $f['name'] }}">{{ $f['label'] }}</label>
                                        <select id="report-filter-{{ $f['name'] }}" multiple size="4" name="{{ $f['name'] }}[]" aria-describedby="multi-select-help" class="form-select w-full min-w-0">
                                            @foreach($f['options'] as $ov => $ol)
                                                <option value="{{ $ov }}" @selected(in_array((string) $ov, array_map('strval', (array) request($f['name'], []))))>{{ $ol }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @elseif($f['type'] === 'select')
                                    <div class="min-w-0">
                                        <label class="form-label" for="report-filter-{{ $f['name'] }}">{{ $f['label'] }}</label>
                                        <select id="report-filter-{{ $f['name'] }}" name="{{ $f['name'] }}" class="form-select w-full min-w-0">
                                            @foreach($f['options'] as $ov => $ol)
                                                <option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @else
                                    <div class="min-w-0">
                                        <label class="form-label" for="report-filter-{{ $f['name'] }}">{{ $f['label'] }}</label>
                                        <input id="report-filter-{{ $f['name'] }}" type="{{ $f['type'] }}" name="{{ $f['name'] }}" value="{{ $val }}" class="form-input w-full min-w-0">
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @if(collect($filters)->contains('type', 'multi'))
                            <p id="multi-select-help" class="mt-3 text-xs text-slate-500">For multi-select lists, hold Ctrl (Windows) or Command (Mac) while choosing additional options.</p>
                        @endif
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                            <button class="primary-button" type="submit">Apply filters</button>
                            @if(!empty($spec['clearUrl']))
                                <a class="text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-emerald-800" href="{{ $spec['clearUrl'] }}">Clear all filters</a>
                            @endif
                        </div>
                    </div>
                </details>
            @endif
            <div role="group" aria-label="Export report" class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-sm">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Export current results</span>
                @foreach(($spec['links'] ?? []) as $l)<a class="secondary-button min-h-9 px-3 py-1.5 text-sm" href="{{ $l[1] }}">{{ $l[0] }}</a>@endforeach
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="xlsx">Excel</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="csv">CSV</button>
                <button class="secondary-button min-h-9 px-3 py-1.5 text-sm" type="submit" name="export" value="pdf">Print / PDF</button>
            </div>
        </form>
        @if(!empty($spec['kpis']))
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                @foreach($spec['kpis'] as [$kl, $kv, $kt])
                    <div class="rounded-xl border border-emerald-100 bg-white p-3.5 shadow-sm">
                        <div class="text-xs font-medium text-slate-500">{{ $kl }}</div>
                        <div class="mt-1 text-base font-semibold text-slate-900">@if($kt === 'pct'){{ number_format((float) $kv, 1) }}%@elseif($kt === 'money'){{ \App\Support\Format::inr($kv) }}@elseif($kt === 'text'){{ $kv }}@else{{ number_format((float) $kv) }}@endif</div>
                    </div>
                @endforeach
            </div>
        @endif
        @if(!empty($spec['note']))<p class="rounded-lg border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm leading-6 text-slate-600">{{ $spec['note'] }}</p>@endif
        @if(array_key_exists('resultCount', $spec) && $resultCount === 0)
            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm" role="status">
                <h2 class="text-base font-semibold text-slate-900">No matching results</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $spec['emptyMessage'] ?? 'Try adjusting your filters and run the report again.' }}</p>
                @if(!empty($spec['clearUrl']))<a class="primary-button mt-4" href="{{ $spec['clearUrl'] }}">Clear filters</a>@endif
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                    <h2 class="font-semibold text-slate-900">Report results</h2>
                    <span class="text-sm text-slate-500">{{ number_format($resultCount) }} {{ $spec['resultLabel'] ?? 'rows' }}</span>
                </div>
                <div class="overflow-x-auto"><table class="data-table compact-data-table {{ $spec['tableClass'] ?? '' }}">
                    <caption class="sr-only">{{ $spec['title'] }} results</caption>
                    <thead><tr>@foreach($spec['columns'] as $c)
                        @php($stickyClass = ($spec['tableClass'] ?? '') === 'unit-register-table' && $c[1] === 'sr' ? 'sticky left-0 z-30 w-12 min-w-12 bg-slate-50' : ((($spec['tableClass'] ?? '') === 'unit-register-table' && $c[1] === 'code') ? 'sticky left-12 z-20 min-w-32 bg-slate-50 shadow-sm' : ''))
                        <th scope="col" class="{{ in_array($c[2] ?? '', ['money', 'number', 'pct']) ? 'text-right' : '' }} {{ $stickyClass }}">{{ $c[0] }}</th>
                    @endforeach</tr></thead><tbody>
                @forelse($spec['rows'] as $r)
                    <tr class="{{ $r['_class'] ?? '' }}">@foreach($spec['columns'] as $c)
                        @php($stickyClass = ($spec['tableClass'] ?? '') === 'unit-register-table' && $c[1] === 'sr' ? 'sticky left-0 z-20 w-12 min-w-12 '.(($r['_class'] ?? '') === 'grand-total-row' ? 'bg-emerald-50' : 'bg-white') : ((($spec['tableClass'] ?? '') === 'unit-register-table' && $c[1] === 'code') ? 'sticky left-12 z-10 min-w-32 '.(($r['_class'] ?? '') === 'grand-total-row' ? 'bg-emerald-50' : 'bg-white').' shadow-sm' : ''))
                        @php($v = $r[$c[1]] ?? null)
                        <td class="{{ in_array($c[2] ?? '', ['money', 'number', 'pct']) ? 'text-right whitespace-nowrap' : '' }} {{ $stickyClass }}">@if(($c[2] ?? '') === 'money' && $v !== null && $v !== ''){{ \App\Support\Format::inr($v) }}@elseif(($c[2] ?? '') === 'pct' && $v !== null && $v !== ''){{ number_format((float) $v, 1) }}%@if(($c[3] ?? '') === 'bar')<div class="mt-0.5 h-1.5 w-full rounded bg-slate-200"><div class="h-1.5 rounded bg-emerald-600" style="width: {{ max(0, min(100, (float) $v)) }}%"></div></div>@endif @elseif(($c[2] ?? '') === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@elseif(($c[2] ?? '') === 'number' && is_numeric($v)){{ rtrim(rtrim(number_format((float) $v, 3), '0'), '.') }}@else{{ $v }}@endif</td>
                    @endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($spec['columns']) }}" class="text-center text-slate-500">No data.</td></tr>
                @endforelse
                    </tbody>
                </table></div>
            </div>
        @endif
    </div>
</x-layouts.admin>
