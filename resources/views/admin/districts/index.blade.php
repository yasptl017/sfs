<x-layouts.admin title="Districts & talukas | Forest Inventory" heading="Districts & talukas" subheading="Used for beneficiaries - choosing a taluka fills in its district">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <div class="grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('districts.store') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">@csrf
                <h2 class="text-base font-semibold text-slate-950">Add district</h2>
                <div class="mt-3 flex flex-wrap items-end gap-3"><div><label class="form-label">Name</label><input name="name" class="form-input" required></div><div><label class="form-label">DBT code</label><input name="district_code" class="form-input w-28"></div><button class="primary-button" type="submit">Add</button></div>
            </form>
            <form method="POST" action="{{ route('talukas.store') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">@csrf
                <h2 class="text-base font-semibold text-slate-950">Add taluka</h2>
                <div class="mt-3 flex flex-wrap items-end gap-3"><div><label class="form-label">District</label><select name="district_id" class="form-select" required>@foreach($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                    <div><label class="form-label">Name</label><input name="name" class="form-input" required></div><div><label class="form-label">DBT code</label><input name="taluka_code" class="form-input w-28"></div><button class="primary-button" type="submit">Add</button></div>
            </form>
        </div>
        @foreach($districts as $d)
            <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <form method="POST" action="{{ route('districts.update', $d->id) }}" class="flex flex-wrap items-end gap-3 border-b border-slate-200 px-5 py-3">@csrf @method('PUT')
                    <div><label class="form-label">District</label><input name="name" class="form-input" value="{{ $d->name }}" required></div>
                    <div><label class="form-label">DBT code</label><input name="district_code" class="form-input w-28" value="{{ $d->district_code }}"></div>
                    <button class="secondary-button" type="submit">Save</button>
                    @if(! $usedDistrict[$d->id] && ! ($talukas[$d->id] ?? collect())->count())<button class="secondary-button border-red-200 bg-red-50 text-red-700" type="submit" form="del-d-{{ $d->id }}" onclick="return confirm('Delete this district?')">Delete</button>@endif
                </form>
                <form id="del-d-{{ $d->id }}" method="POST" action="{{ route('districts.destroy', $d->id) }}">@csrf @method('DELETE')</form>
                <table class="data-table compact-data-table"><thead><tr><th>Taluka</th><th>DBT code</th><th></th></tr></thead><tbody>
                    @forelse($talukas[$d->id] ?? [] as $t)
                        <tr><td colspan="3"><form method="POST" action="{{ route('talukas.update', $t->id) }}" class="flex flex-wrap items-center gap-2">@csrf @method('PUT')
                            <input name="name" class="form-input w-56" value="{{ $t->name }}" required><input name="taluka_code" class="form-input w-28" value="{{ $t->taluka_code }}" placeholder="DBT code">
                            <button class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" type="submit">Save</button>
                            @unless($usedTaluka[$t->id])<button class="secondary-button min-h-7 px-2 py-0.5 text-[11px] text-red-700" type="submit" form="del-t-{{ $t->id }}" onclick="return confirm('Delete this taluka?')">Delete</button>@endunless
                        </form><form id="del-t-{{ $t->id }}" method="POST" action="{{ route('talukas.destroy', $t->id) }}">@csrf @method('DELETE')</form></td></tr>
                    @empty<tr><td colspan="3" class="text-center">No talukas yet.</td></tr>@endforelse
                </tbody></table>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
