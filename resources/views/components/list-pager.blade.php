@props(['paginator'])
{{-- Below a list: page links, and a "go to page" box for long lists --}}
@if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->hasPages())
    <div class="list-pager">
        <div>{{ $paginator->onEachSide(1)->links() }}</div>
        @if($paginator->lastPage() > 5)
            <form method="GET" class="list-goto">
                @foreach(request()->except(['page', 'export']) as $k => $v)
                    @unless(is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endunless
                @endforeach
                <label>Page <input type="number" name="page" min="1" max="{{ $paginator->lastPage() }}" value="{{ $paginator->currentPage() }}"> of {{ number_format($paginator->lastPage()) }}</label>
                <button type="submit">Go</button>
            </form>
        @endif
    </div>
@endif
