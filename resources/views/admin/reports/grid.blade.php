<x-layouts.admin :title="$spec['title'].' | Forest Inventory'" :heading="$spec['title']" subheading="Live report">
    <div class="space-y-4">
        <p class="text-sm text-slate-600"><a class="text-emerald-700 underline" href="{{ route('reports.index') }}">&larr; Reports &amp; Statements</a> &middot; {{ $spec['definition'] }}</p>
        @if(!empty($spec['tabs']))
            <div class="flex gap-2 border-b border-emerald-100">@foreach($spec['tabs'] as $k => $l)<a class="px-4 py-2 text-sm font-semibold {{ $spec['tab'] === $k ? 'border-b-2 border-emerald-700 text-emerald-800' : 'text-slate-500' }}" href="{{ request()->fullUrlWithQuery(['tab' => $k]) }}">{{ $l }}</a>@endforeach</div>
        @endif
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-lg border border-emerald-100 bg-white p-4 shadow-sm">
            @if(!empty($spec['tab']))<input type="hidden" name="tab" value="{{ $spec['tab'] }}">@endif
            @foreach($spec['filters'] as $f)
                @php($val = request($f['name'], $f['default'] ?? ''))
                @if($f['type'] === 'check')
                    <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="{{ $f['name'] }}" value="1" @checked(request()->boolean($f['name']))> {{ $f['label'] }}</label>
                @elseif($f['type'] === 'multi')
                    <div><label class="form-label">{{ $f['label'] }}</label><select multiple size="4" name="{{ $f['name'] }}[]" class="form-select min-w-40">@foreach($f['options'] as $ov => $ol)<option value="{{ $ov }}" @selected(in_array((string) $ov, array_map('strval', (array) request($f['name'], []))))>{{ $ol }}</option>@endforeach</select></div>
                @elseif($f['type'] === 'select')
                    <div><label class="form-label">{{ $f['label'] }}</label><select name="{{ $f['name'] }}" class="form-select">@foreach($f['options'] as $ov => $ol)<option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>@endforeach</select></div>
                @else
                    <div><label class="form-label">{{ $f['label'] }}</label><input type="{{ $f['type'] }}" name="{{ $f['name'] }}" value="{{ $val }}" class="form-input"></div>
                @endif
            @endforeach
            <button class="primary-button" type="submit">Show</button>
            <span class="ml-auto flex gap-2 text-sm">
                @foreach(($spec['links'] ?? []) as $l)<a class="secondary-button text-xs py-1 px-2" href="{{ $l[1] }}">{{ $l[0] }}</a>@endforeach
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel</a>
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
                <a class="secondary-button text-xs py-1 px-2" href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}">Print / PDF</a>
            </span>
        </form>
        @if(!empty($spec['kpis']))
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
                @foreach($spec['kpis'] as [$kl, $kv, $kt])
                    <div class="rounded-lg border border-emerald-100 bg-white p-3 shadow-sm"><div class="text-xs text-slate-500">{{ $kl }}</div><div class="text-base font-semibold text-slate-900">@if($kt === 'pct'){{ number_format((float) $kv, 1) }}%@elseif($kt === 'money'){{ \App\Support\Format::inr($kv) }}@else{{ number_format((float) $kv) }}@endif</div></div>
                @endforeach
            </div>
        @endif
        @if(!empty($spec['note']))<p class="text-xs text-slate-500">{{ $spec['note'] }}</p>@endif
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-3 text-sm text-slate-600">{{ number_format(count($spec['rows'])) }} rows</div>
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr>@foreach($spec['columns'] as $c)<th class="{{ in_array($c[2] ?? '', ['money', 'number', 'pct']) ? 'text-right' : '' }}">{{ $c[0] }}</th>@endforeach</tr></thead><tbody>
                @forelse($spec['rows'] as $r)
                    <tr class="{{ $r['_class'] ?? '' }}">@foreach($spec['columns'] as $c)
                        @php($v = $r[$c[1]] ?? null)
                        <td class="{{ in_array($c[2] ?? '', ['money', 'number', 'pct']) ? 'text-right whitespace-nowrap' : '' }}">@if(($c[2] ?? '') === 'money' && $v !== null && $v !== ''){{ \App\Support\Format::inr($v) }}@elseif(($c[2] ?? '') === 'pct' && $v !== null && $v !== ''){{ number_format((float) $v, 1) }}%@if(($c[3] ?? '') === 'bar')<div class="mt-0.5 h-1.5 w-full rounded bg-slate-200"><div class="h-1.5 rounded bg-emerald-600" style="width: {{ max(0, min(100, (float) $v)) }}%"></div></div>@endif @elseif(($c[2] ?? '') === 'date' && $v){{ \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') }}@elseif(($c[2] ?? '') === 'number' && is_numeric($v)){{ rtrim(rtrim(number_format((float) $v, 3), '0'), '.') }}@else{{ $v }}@endif</td>
                    @endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($spec['columns']) }}" class="text-center text-slate-500">No data.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>
</x-layouts.admin>
