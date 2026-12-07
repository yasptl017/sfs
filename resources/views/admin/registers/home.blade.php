<x-layouts.admin title="Registers & Rates | Forest Inventory" heading="Registers & Rates" subheading="Financial year {{ \App\Support\CurrentFinancialYear::model()->code }} - open a register to search, filter, sort, export, add or edit">
    <div class="space-y-6">
        <div>
            <label class="form-label" for="regFind">Find a register</label>
            <input id="regFind" type="search" class="form-input max-w-md" placeholder="Type to narrow the list..." autocomplete="off">
        </div>
        @foreach($groups as $group => $items)
            <section class="reg-group">
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $group }}</h2>
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($items as $k => $it)
                        <div class="reg-card rounded-lg border border-emerald-100 bg-white p-4" data-title="{{ strtolower($it['title']) }}">
                            <a class="text-base font-semibold text-emerald-800 hover:underline" href="{{ route('registers.index', $k) }}">{{ $it['title'] }}</a>
                            <div class="mt-1 text-sm text-slate-600">{{ number_format($it['count']) }} {{ $it['count'] === 1 ? 'record' : 'records' }}</div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('registers.index', $k) }}">Open / search</a>
                                @if($it['canEdit'])<a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('registers.create', $k) }}">+ Add</a>@endif
                                @if($it['manage'])<a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route($it['manage']['route']) }}">{{ $it['manage']['label'] }}</a>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <script>
        document.getElementById('regFind').addEventListener('input', function () {
            const t = this.value.trim().toLowerCase();
            document.querySelectorAll('.reg-card').forEach(c => c.style.display = !t || c.dataset.title.includes(t) ? '' : 'none');
            document.querySelectorAll('.reg-group').forEach(g => g.style.display = [...g.querySelectorAll('.reg-card')].some(c => c.style.display !== 'none') ? '' : 'none');
        });
    </script>
</x-layouts.admin>
