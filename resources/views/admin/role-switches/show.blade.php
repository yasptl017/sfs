<x-layouts.admin title="Role switch #{{ $s->id }} | Forest Inventory" heading="Role switch #{{ $s->id }}" subheading="{{ $s->division_name }} working as {{ $s->range_name }} range">
    @php($t = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v, 'UTC')->timezone($tz)->format('d M Y H:i:s') : '')
    @php($show = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v)
    <div class="space-y-5">
        <a class="secondary-button" href="{{ route('admin.role-switches.index') }}">&larr; All switches</a>

        <div class="grid gap-3 rounded-lg border border-emerald-100 bg-white p-5 text-sm shadow-sm sm:grid-cols-3">
            <div><span class="text-slate-500">Division user</span><br><strong>{{ $s->division_name }}</strong></div>
            <div><span class="text-slate-500">Worked as range</span><br><strong>{{ $s->range_name }}</strong></div>
            <div><span class="text-slate-500">How it ended</span><br><strong>{{ $s->ended_at ? ucfirst($s->end_reason) : 'In progress' }}</strong></div>
            <div><span class="text-slate-500">Started (IST)</span><br>{{ $t($s->started_at) }}</div>
            <div><span class="text-slate-500">Ended (IST)</span><br>{{ $t($s->ended_at) }}</div>
            <div><span class="text-slate-500">Computer</span><br>{{ $s->ip }} <span class="text-xs text-slate-500">{{ $s->user_agent }}</span></div>
        </div>

        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-4"><h2 class="font-semibold text-slate-950">Changes made ({{ $changes->count() }})</h2>
                <p class="mt-1 text-sm text-slate-500">"Saved form" is what was submitted on a screen; the rows below it are the records it created, changed (old and new value of each changed field) or deleted.</p></div>
            <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Time (IST)</th><th>What</th><th>Screen / table</th><th>Details</th></tr></thead><tbody>
                @forelse($changes as $c)
                    @php($old = $c->old_values ? json_decode($c->old_values, true) : [])
                    @php($new = $c->new_values ? json_decode($c->new_values, true) : [])
                    <tr class="{{ $c->kind === 'request' ? 'bg-emerald-50/60' : '' }} align-top">
                        <td class="whitespace-nowrap">{{ $t($c->happened_at) }}</td>
                        <td class="whitespace-nowrap font-semibold">
                            @switch($c->kind)
                                @case('request') Saved form @break
                                @case('created') <span class="text-emerald-700">Created</span> @break
                                @case('updated') <span class="text-amber-700">Changed</span> @break
                                @case('deleted') <span class="text-rose-700">Deleted</span> @break
                            @endswitch
                        </td>
                        <td class="text-xs">
                            @if($c->kind === 'request')
                                {{ $c->method }} {{ $c->route_name }}<br><span class="text-slate-500">result {{ $c->status }}{{ $c->status >= 400 ? ' (refused / error - nothing saved)' : '' }}</span>
                            @else
                                {{ $c->table_name }} #{{ $c->record_id }}
                            @endif
                        </td>
                        <td class="text-xs">
                            @if($c->kind === 'updated')
                                <table class="min-w-full"><tr class="text-slate-500"><th class="pr-3 text-left">Field</th><th class="pr-3 text-left">Old</th><th class="text-left">New</th></tr>
                                    @foreach($new as $k => $v)<tr><td class="pr-3 font-semibold">{{ $k }}</td><td class="pr-3 text-rose-700">{{ $show($old[$k] ?? null) }}</td><td class="text-emerald-700">{{ $show($v) }}</td></tr>@endforeach
                                </table>
                            @else
                                <details><summary class="cursor-pointer text-emerald-800">{{ count($c->kind === 'deleted' ? $old : $new) }} values</summary>
                                    <table class="mt-1 min-w-full">
                                        @foreach(($c->kind === 'deleted' ? $old : $new) as $k => $v)<tr><td class="pr-3 font-semibold">{{ $k }}</td><td class="break-all">{{ $show($v) }}</td></tr>@endforeach
                                    </table>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Nothing was changed during this switch.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>
</x-layouts.admin>
