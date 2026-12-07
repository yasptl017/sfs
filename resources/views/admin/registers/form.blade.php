@php
    use App\Support\Format;
    $edit = $row !== null;
    $f = fn ($col) => old($col, $edit ? ($row->{$col} ?? '') : '');
@endphp
<x-layouts.admin title="{{ $def['title'] }} | Forest Inventory" heading="{{ $edit ? 'Edit' : 'Add' }} - {{ $def['title'] }}" subheading="Financial year {{ \App\Support\CurrentFinancialYear::model()->code }}">
    <div class="space-y-5">
        <a class="secondary-button" href="{{ route('registers.index', $key) }}">&larr; Back to {{ strtolower($def['title']) }}</a>
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        @if($edit && $usedBy)<div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-900">This record is used in {{ $usedBy }}, so its code is locked and it cannot be deleted.</div>@endif

        <form method="POST" action="{{ $edit ? route('registers.update', [$key, $row->id]) : route('registers.store', $key) }}" class="space-y-5">
            @csrf @if($edit) @method('PUT') @endif
            <section class="rounded-lg border border-emerald-100 bg-white shadow-sm">
                <div class="grid gap-4 p-5 md:grid-cols-2 xl:grid-cols-3">
                    @if(($form['office'] ?? false))
                        <div><label class="form-label" for="range_id">Office</label>
                            <select id="range_id" name="range_id" class="form-select" @if($form['office'] === true) required @endif>
                                @if($form['office'] === 'optional' && ! auth()->user()->isRange())<option value="">All ranges</option>@endif
                                @foreach($offices as $o)<option value="{{ $o->id }}" @selected((string) old('range_id', $edit ? $row->range_id : ($offices->count() === 1 ? $o->id : '')) === (string) $o->id)>{{ $o->name }}</option>@endforeach
                            </select></div>
                    @endif
                    @foreach($form['fields'] as $fd)
                        @php([$col, $label, $type] = $fd)
                        @php($req = $fd[3] ?? false)
                        @php($ro = $lockedCode === $col)
                        <div class="@if($type === 'textarea') md:col-span-2 xl:col-span-3 @endif">
                            <label class="form-label" for="{{ $col }}">{{ $label }}@if($req) *@endif</label>
                            @if($type === 'textarea')
                                <textarea id="{{ $col }}" name="{{ $col }}" rows="2" class="form-input" @required($req)>{{ $f($col) }}</textarea>
                            @elseif($type === 'date')
                                <input id="{{ $col }}" name="{{ $col }}" type="date" class="form-input" value="{{ $f($col) ? \Illuminate\Support\Carbon::parse($f($col))->format('Y-m-d') : '' }}" @required($req)>
                            @elseif($type === 'bool')
                                <input type="hidden" name="{{ $col }}" value="0"><label class="inline-flex items-center gap-2 text-sm"><input id="{{ $col }}" name="{{ $col }}" type="checkbox" value="1" @checked(old($col, $edit ? ($row->{$col} ?? 1) : 1))> Yes</label>
                            @elseif($type === 'int')
                                <input id="{{ $col }}" name="{{ $col }}" type="number" min="0" step="1" class="form-input" value="{{ $f($col) }}" @required($req)>
                            @elseif($type === 'sdecimal')
                                <input id="{{ $col }}" name="{{ $col }}" type="number" step="any" class="form-input" value="{{ $f($col) !== '' ? rtrim(rtrim(number_format((float) $f($col), 4, '.', ''), '0'), '.') : '' }}" @required($req)>
                            @elseif($type === 'decimal')
                                <input id="{{ $col }}" name="{{ $col }}" type="number" min="0" step="any" class="form-input" value="{{ $f($col) !== '' ? rtrim(rtrim(number_format((float) $f($col), 4, '.', ''), '0'), '.') : '' }}" @required($req)>
                            @else
                                <input id="{{ $col }}" name="{{ $col }}" type="text" class="form-input @if($ro) bg-slate-50 @endif" value="{{ $f($col) }}" @required($req) @readonly($ro)>
                            @endif
                            @error($col)<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    @if(! empty($form['formula']))<p class="text-xs text-slate-500 md:col-span-2 xl:col-span-3">Total, total deduction and net amount are worked out when you save (pay + allowances; GPF + CPF + P.Tax + insurance + TDS; total - deduction).</p>@endif
                    @if(! empty($form['auto']))<p class="text-xs text-slate-500 md:col-span-2 xl:col-span-3">Amount is worked out as rate x quantity.</p>@endif
                </div>
            </section>
            <div class="flex gap-3"><button class="primary-button" type="submit">{{ $edit ? 'Save changes' : 'Add record' }}</button><a class="secondary-button" href="{{ route('registers.index', $key) }}">Cancel</a></div>
        </form>

        @if($edit && ! $usedBy)
            <form method="POST" action="{{ route('registers.destroy', [$key, $row->id]) }}" onsubmit="return confirm('Delete this record? This cannot be undone.')">@csrf @method('DELETE')
                <button class="secondary-button border-red-200 bg-red-50 text-red-700" type="submit">Delete this record</button></form>
        @endif

        @if($rates !== null)
            <section class="rounded-lg border border-emerald-100 bg-white shadow-sm">
                <div class="border-b border-emerald-100 px-5 py-3"><h2 class="text-base font-semibold text-slate-950">Rates by effective date</h2></div>
                <form method="POST" action="{{ route('registers.rates.add', [$key, $row->id]) }}" class="flex flex-wrap items-end gap-3 p-4">@csrf
                    <div><label class="form-label" for="effective_from">Effective from</label><input id="effective_from" name="effective_from" type="date" class="form-input" required></div>
                    <div><label class="form-label" for="rate">Rate</label><input id="rate" name="rate" type="number" min="0" step="any" class="form-input" required></div>
                    <button class="primary-button" type="submit">Add rate</button></form>
                <table class="data-table compact-data-table"><thead><tr><th>Effective from</th><th class="text-right">Rate</th><th></th></tr></thead><tbody>
                    @forelse($rates as $r)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($r->effective_from)->format('d-m-Y') }}</td><td class="text-right">{{ Format::inr($r->rate) }}</td>
                            <td><form method="POST" action="{{ route('registers.rates.delete', [$key, $row->id, $r->id]) }}" onsubmit="return confirm('Delete this rate?')">@csrf @method('DELETE')<button class="secondary-button min-h-7 px-2 py-0.5 text-[11px] text-red-700" type="submit">Delete</button></form></td></tr>
                    @empty<tr><td colspan="3" class="text-center">No rates yet.</td></tr>@endforelse
                </tbody></table>
            </section>
        @endif
    </div>
</x-layouts.admin>
