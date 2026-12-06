@php use App\Support\Format; @endphp
<x-layouts.admin title="Party limits | Forest Inventory" heading="Party payment limits" subheading="Financial year {{ $fy }}">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">Default limit per party for the year</h2>
            <p class="mt-1 text-sm text-slate-600">Applies to every party that has no limit of its own. Enter 0 for no default limit. When a party's vouchers for the year go past its limit, the party is listed below and a voucher that would take it further is refused until you raise that party's limit.</p>
            <form method="POST" action="{{ route('party-limits.default') }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf
                <div><label class="form-label" for="default_limit">Default yearly limit (Rs)</label><input id="default_limit" name="default_limit" type="number" min="0" step="0.01" class="form-input" value="{{ old('default_limit', $default + 0) }}" required></div>
                <button class="primary-button" type="submit">Save default</button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-950">Parties - paid against limit</h2>
                <form method="GET" class="flex flex-wrap items-end gap-2">
                    <input name="q" value="{{ $q }}" class="form-input" placeholder="Party name or code">
                    <select name="status" class="form-select"><option value="">All</option>@foreach(['Over limit','Near limit','Within limit','No limit'] as $s)<option @selected($status === $s)>{{ $s }}</option>@endforeach</select>
                    <button class="secondary-button" type="submit">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr><th>Party</th><th>Code</th><th class="text-right">Vouchers</th><th class="text-right">Paid to date</th><th class="text-right">Limit</th><th class="text-right">Balance</th><th>Status</th><th>Change limit</th></tr></thead><tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r['party_name'] }}</td><td>{{ $r['party_code'] }}</td><td class="text-right">{{ $r['vouchers'] }}</td>
                        <td class="text-right">{{ Format::inr($r['used']) }}</td>
                        <td class="text-right">{{ $r['limit'] !== null ? Format::inr($r['limit']) : '-' }}@if($r['own']) <span class="text-[10px] text-slate-500">(own)</span>@endif</td>
                        <td class="text-right">{{ $r['balance'] !== null ? Format::inr($r['balance']) : '-' }}</td>
                        <td><span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ ['Over limit' => 'bg-rose-100 text-rose-800', 'Near limit' => 'bg-amber-100 text-amber-800', 'Within limit' => 'bg-emerald-100 text-emerald-800', 'No limit' => 'bg-slate-100 text-slate-600'][$r['status']] }}">{{ $r['status'] }}</span></td>
                        <td><form method="POST" action="{{ route('party-limits.party') }}" class="flex items-center gap-1">@csrf
                            <input type="hidden" name="party_code" value="{{ $r['party_code'] }}"><input type="hidden" name="party_name" value="{{ $r['party_name'] }}">
                            <input name="limit_amount" type="number" min="0" step="0.01" class="form-input w-32" value="{{ $r['limit'] !== null ? $r['limit'] + 0 : '' }}" required>
                            <input name="remark" class="form-input w-32" placeholder="Remark" value="{{ $r['remark'] }}">
                            <button class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" type="submit">Save</button></form>
                            @if($r['own'])<form method="POST" action="{{ route('party-limits.reset') }}" class="mt-1">@csrf<input type="hidden" name="party_code" value="{{ $r['party_code'] }}"><button class="text-[11px] text-slate-500 underline" type="submit">Back to default</button></form>@endif
                        </td>
                    </tr>
                @empty<tr><td colspan="8" class="text-center">No parties to show.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
</x-layouts.admin>
