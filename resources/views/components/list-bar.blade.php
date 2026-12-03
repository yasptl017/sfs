@props(['paginator' => null, 'export' => true])
{{-- Above a list: how many records, rows per page, export of the whole filtered + sorted list --}}
<div {{ $attributes->class(['list-bar']) }}>
    <div class="list-count">
        @if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            @if($paginator->total())
                Showing <strong>{{ number_format($paginator->firstItem()) }}-{{ number_format($paginator->lastItem()) }}</strong> of <strong>{{ number_format($paginator->total()) }}</strong>
            @else
                No records
            @endif
        @elseif($paginator instanceof \Illuminate\Support\Collection || is_array($paginator))
            <strong>{{ number_format(count($paginator)) }}</strong> records
        @endif
        @if(request('sort'))
            <a class="list-clear-sort" href="{{ request()->fullUrlWithQuery(['sort' => null, 'dir' => null, 'page' => null]) }}" title="Back to the normal order">clear sort</a>
        @endif
    </div>
    <div class="list-actions">
        @if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <form method="GET" class="list-perpage">
                @foreach(request()->except(['per_page', 'page', 'export']) as $k => $v)
                    @if(is_array($v))
                        @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                    @else
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <label for="perPage{{ $attributes->get('id', '') }}">Rows</label>
                <select id="perPage{{ $attributes->get('id', '') }}" name="per_page" onchange="this.form.submit()">
                    @foreach(\App\Support\ListTools::PER_PAGE as $n)<option value="{{ $n }}" @selected($paginator->perPage() == $n)>{{ $n }}</option>@endforeach
                </select>
            </form>
        @endif
        @if($export)
            <span class="list-export-label">Export</span>
            @foreach(\App\Support\ListTools::EXPORTS as $fmt => $label)
                <a class="list-export list-export-{{ $fmt }}" href="{{ request()->fullUrlWithQuery(['export' => $fmt, 'page' => null]) }}" @if($fmt === 'pdf') target="_blank" rel="noopener" @endif title="{{ $label }} of all records matching the filters, in the current order">{{ $label }}</a>
            @endforeach
        @endif
    </div>
</div>
