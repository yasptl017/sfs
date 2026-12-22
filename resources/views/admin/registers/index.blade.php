@php
    use App\Support\Format;
    $cell = function ($row, array $col) {
        $v = $row->{$col[1]} ?? null;
        if ($v === null || $v === '') return '-';
        return match ($col[2] ?? 'text') {
            'money' => Format::inr($v),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v) ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : $v,
            'num' => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.'),
            default => $v,
        };
    };
@endphp
<x-layouts.admin title="{{ $def['title'] }} | Forest Inventory" heading="{{ $def['title'] }}" subheading="Financial year {{ \App\Support\CurrentFinancialYear::model()->code }} - {{ number_format($totals['_count']) }} records">
    <div class="space-y-5">
        <div class="flex flex-wrap gap-2">
            <a class="secondary-button min-h-8 px-3 py-1 text-xs" href="{{ route('registers.home') }}">&larr; All registers</a>
            @foreach($menu as $group => $items)
                @foreach($items as $k => $title)
                    <a class="{{ $k === $key ? 'primary-button' : 'secondary-button' }} min-h-8 px-3 py-1 text-xs" href="{{ route('registers.index', $k) }}">{{ $title }}</a>
                @endforeach
            @endforeach
        </div>

        @if($canEdit || $manage)
            <div class="flex flex-wrap items-center gap-3">
                @if($canEdit)<a class="primary-button" href="{{ route('registers.create', $key) }}">+ Add record</a>@endif
                @if($manage)<a class="primary-button" href="{{ route($manage['route']) }}">{{ $manage['label'] }} &rarr;</a>@endif
                @if($canEdit)<span class="text-xs text-slate-500">Use Edit on a row to change or delete it. Every change is recorded.</span>@endif
            </div>
        @endif

        <form method="GET" class="grid gap-3 rounded-lg border border-emerald-100 bg-white p-4 md:grid-cols-3 xl:grid-cols-6">
            <div class="xl:col-span-2"><label class="form-label" for="q">Search</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Search {{ strtolower($def['title']) }}..."></div>
            @if($rangeOptions->isNotEmpty())
                <div><label class="form-label" for="range_id">Office</label>
                    <select id="range_id" name="range_id" class="form-select"><option value="">All</option>@foreach($rangeOptions as $r)<option value="{{ $r->id }}" @selected(($filters['range_id'] ?? '') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            @endif
            @foreach($def['filters'] as $col => $label)
                <div><label class="form-label" for="f_{{ $col }}">{{ $label }}</label>
                    <select id="f_{{ $col }}" name="f_{{ $col }}" class="form-select"><option value="">All</option>@foreach($filterOptions[$col] as $o)<option @selected(($filters['f_'.$col] ?? '') === (string) $o)>{{ $o }}</option>@endforeach</select></div>
            @endforeach
            <div class="flex items-end gap-3"><button class="primary-button" type="submit">Apply</button><a class="secondary-button" href="{{ route('registers.index', $key) }}">Reset</a></div>
        </form>

        @if(!empty($def['sum']))
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div class="rounded-lg border border-emerald-100 bg-white px-4 py-3"><div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Records</div><div class="mt-1 text-lg font-bold text-slate-950">{{ number_format($totals['_count']) }}</div></div>
                @foreach($def['sum'] as $col)
                    @php($lab = collect($def['columns'])->firstWhere(1, $col)[0] ?? ucfirst(str_replace('_', ' ', $col)))
                    <div class="rounded-lg border border-emerald-100 bg-white px-4 py-3"><div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total - {{ $lab }}</div><div class="mt-1 text-lg font-bold text-slate-950">{{ Format::inr($totals[$col] ?? 0) }}</div></div>
                @endforeach
            </div>
        @endif

        <x-list-bar :paginator="$rows" />
        <div class="overflow-x-auto rounded-lg border border-emerald-100 bg-white">
            <table class="data-table compact-data-table min-w-[70rem]">
                <thead><tr>
                    @if(($def['detail'] ?? true) !== false || $canEdit)<th>Actions</th>@endif
                    @foreach($def['columns'] as $col)<x-sort-th :key="$col[1]" :label="e($col[0])" :right="in_array($col[2] ?? '', ['money'])" />@endforeach
                </tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @if(($def['detail'] ?? true) !== false || $canEdit)<td class="whitespace-nowrap">
                                @if(($def['detail'] ?? true) !== false)<a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('registers.show', [$key, $row->id]) }}">View</a>@endif
                                @if($canEdit && (! $officeRows || ! auth()->user()->isRange() || (int) ($row->range_id ?? 0) === auth()->id()))<a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('registers.edit', [$key, $row->id]) }}">Edit</a>@endif
                            </td>@endif
                            @foreach($def['columns'] as $col)
                                <td class="{{ in_array($col[2] ?? '', ['money']) ? 'text-right' : '' }} max-w-[22rem] truncate" title="{{ $row->{$col[1]} ?? '' }}">{{ $cell($row, $col) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($def['columns']) + 1 }}" class="text-center">{{ ($totals['_count'] ?? 0) === 0 && ! collect($filters)->except(['page', 'per_page', 'sort', 'dir'])->filter()->isNotEmpty() ? 'No records yet for '.\App\Support\CurrentFinancialYear::model()->code.'.' : 'No records match.' }}@if($canEdit && ($totals['_count'] ?? 0) === 0) <a class="text-emerald-700 underline" href="{{ route('registers.create', $key) }}">Add one</a>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-list-pager :paginator="$rows" />
    </div>
</x-layouts.admin>
