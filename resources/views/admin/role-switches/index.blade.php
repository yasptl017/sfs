<x-layouts.admin title="Role switch log | Forest Inventory" heading="Role switch log" subheading="When a division user worked as one of its ranges, and what was changed (administrator only)">
    <div class="space-y-5">
        <form method="GET" action="{{ route('admin.role-switches.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg border border-emerald-100 bg-white p-4 shadow-sm">
            <div><label class="form-label">Division user</label>
                <select class="form-select" name="division"><option value="">All</option>
                    @foreach($divisions as $d)<option value="{{ $d->id }}" @selected(($filters['division'] ?? null) == $d->id)>{{ $d->name }}</option>@endforeach
                </select></div>
            <div><label class="form-label">Range</label>
                <select class="form-select" name="range"><option value="">All</option>
                    @foreach($ranges as $r)<option value="{{ $r->id }}" @selected(($filters['range'] ?? null) == $r->id)>{{ $r->name }}</option>@endforeach
                </select></div>
            <div><label class="form-label">From</label><input class="form-input" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
            <div><label class="form-label">To</label><input class="form-input" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
            <button class="primary-button" type="submit">Show</button>
            <a class="secondary-button" href="{{ route('admin.role-switches.index') }}">Clear</a>
        </form>

        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-4"><h2 class="font-semibold text-slate-950">Switches</h2>
                <p class="mt-1 text-sm text-slate-500">Times are Indian Standard Time. "Saves" = forms submitted while switched; "Records changed" = rows created, changed or deleted. Open a switch to see every change with its old and new values.</p></div>
            <div class="px-5 pt-3"><x-list-bar :paginator="$switches" /></div>
            <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>#</th><x-sort-th key="division" label="Division user" /><x-sort-th key="range" label="Worked as range" /><x-sort-th key="started" label="Started" /><x-sort-th key="ended" label="Ended" /><th>Duration</th><x-sort-th key="reason" label="How it ended" /><x-sort-th key="requests" label="Saves" right /><x-sort-th key="records" label="Records changed" right /><th>IP</th><th></th></tr></thead><tbody>
                @forelse($switches as $s)
                    @php($start = \Illuminate\Support\Carbon::parse($s->started_at, 'UTC')->timezone($tz))
                    @php($end = $s->ended_at ? \Illuminate\Support\Carbon::parse($s->ended_at, 'UTC')->timezone($tz) : null)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td>{{ $s->division_name }}</td>
                        <td class="font-semibold">{{ $s->range_name }}</td>
                        <td>{{ $start->format('d M Y H:i:s') }}</td>
                        <td>{{ $end?->format('d M Y H:i:s') ?? '' }}</td>
                        <td>{{ $end ? $start->diff($end)->format('%H:%I:%S') : '' }}</td>
                        <td>{!! $end ? e(ucfirst($s->end_reason)) : '<span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">In progress</span>' !!}</td>
                        <td class="text-right">{{ $s->requests }}</td>
                        <td class="text-right">{{ $s->records }}</td>
                        <td class="text-xs text-slate-500">{{ $s->ip }}</td>
                        <td><a class="font-semibold text-emerald-800 underline" href="{{ route('admin.role-switches.show', $s->id) }}">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="py-6 text-center text-slate-500">No role switches recorded.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="px-5"><x-list-pager :paginator="$switches" /></div>
        </div>
    </div>
</x-layouts.admin>
