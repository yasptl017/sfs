@php $f = fn ($c) => old($c, $setting->{$c} ?? ''); @endphp
<x-layouts.admin title="Division settings | Forest Inventory" heading="Division settings" subheading="Office details used on advices, office orders and reports">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <form method="POST" action="{{ route('division-settings.update') }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">@csrf @method('PUT')
            <h2 class="text-base font-semibold text-slate-950">Office details</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach([['division_name','Division name'],['short_code','Short code (3 letters, e.g. SFS)'],['cardex_no','Cardex no.'],['circle_name','Circle'],['district_name','District'],['treasury_code','Treasury code'],['ag_office_code','AG office code'],
                    ['official_email','Official e-mail'],['phone_no','Phone'],['fax_no','Fax'],['remitter_account_no','Remitter account no.'],['remitter_bank_name','Remitter bank'],['remitter_branch_name','Remitter branch'],
                    ['accountant_name','Accountant name'],['accountant_mobile','Accountant mobile (10 digits)'],['dcf_stamp_text','DCF stamp text']] as [$c, $l])
                    <div><label class="form-label" for="{{ $c }}">{{ $l }}</label><input id="{{ $c }}" name="{{ $c }}" class="form-input" value="{{ $f($c) }}" @if($c === 'division_name') required @endif></div>
                @endforeach
                <div><label class="form-label" for="forestry_type">Forestry type</label><select id="forestry_type" name="forestry_type" class="form-select"><option value="">-</option>@foreach($types as $t)<option @selected($f('forestry_type') === $t)>{{ $t }}</option>@endforeach</select></div>
                <div class="md:col-span-2 xl:col-span-3"><label class="form-label" for="reconciliation_address_en">Reconciliation address (English)</label><textarea id="reconciliation_address_en" name="reconciliation_address_en" rows="2" class="form-input">{{ $f('reconciliation_address_en') }}</textarea></div>
                <div class="md:col-span-2 xl:col-span-3"><label class="form-label" for="reconciliation_address_gu">Reconciliation address (Gujarati)</label><textarea id="reconciliation_address_gu" name="reconciliation_address_gu" rows="2" class="form-input">{{ $f('reconciliation_address_gu') }}</textarea></div>
            </div>
            <div class="mt-4"><button class="primary-button" type="submit">Save settings</button></div>
        </form>

        <form method="POST" action="{{ route('division-settings.ranges') }}" class="rounded-lg border border-slate-200 bg-white shadow-sm">@csrf @method('PUT')
            <div class="border-b border-slate-200 px-5 py-3"><h2 class="text-base font-semibold text-slate-950">Ranges - RFO contact and ACF</h2></div>
            <div class="overflow-x-auto"><table class="data-table compact-data-table"><thead><tr><th>Range</th><th>RFO e-mail</th><th>RFO mobile</th><th>ACF jurisdiction</th><th>ACF login</th></tr></thead><tbody>
                @foreach($ranges as $r)
                    <tr><td>{{ $r->name }}</td>
                        <td><input class="form-input" name="ranges[{{ $r->id }}][rfo_email]" value="{{ old("ranges.{$r->id}.rfo_email", $r->rfo_email) }}"></td>
                        <td><input class="form-input w-32" name="ranges[{{ $r->id }}][rfo_mobile]" value="{{ old("ranges.{$r->id}.rfo_mobile", $r->rfo_mobile) }}"></td>
                        <td><input class="form-input" name="ranges[{{ $r->id }}][acf_jurisdiction]" value="{{ old("ranges.{$r->id}.acf_jurisdiction", $r->acf_jurisdiction) }}"></td>
                        <td><select class="form-select" name="ranges[{{ $r->id }}][acf_user_id]"><option value="">-</option>@foreach($acfs as $a)<option value="{{ $a->id }}" @selected((int) $r->acf_user_id === $a->id)>{{ $a->name }}</option>@endforeach</select></td></tr>
                @endforeach
            </tbody></table></div>
            <div class="p-4"><button class="primary-button" type="submit">Save range details</button></div>
        </form>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-950">ACF logins</h2>
            <p class="mt-1 text-sm text-slate-500">An ACF sees and verifies the vouchers of the ranges assigned above. Nothing else.</p>
            <form method="POST" action="{{ route('division-settings.acf.store') }}" class="mt-3 grid gap-3 md:grid-cols-5">@csrf
                <input class="form-input" name="name" placeholder="Name" required><input class="form-input" name="username" placeholder="Username" required>
                <input class="form-input" type="password" name="password" placeholder="Password" required><input class="form-input" type="password" name="password_confirmation" placeholder="Confirm password" required>
                <button class="primary-button" type="submit">Create ACF login</button>
            </form>
            <table class="data-table compact-data-table mt-4"><thead><tr><th>Name</th><th>Username</th><th>Ranges</th><th>Status</th><th></th></tr></thead><tbody>
                @forelse($acfs as $a)
                    <tr><td>{{ $a->name }}</td><td>{{ $a->username }}</td><td>{{ $a->acfRanges()->orderBy('name')->pluck('name')->implode(', ') ?: '-' }}</td><td>{{ $a->is_active ? 'Active' : 'Disabled' }}</td>
                        <td><form method="POST" action="{{ route('division-settings.acf.update', $a) }}" class="flex gap-2">@csrf @method('PUT')<button class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" type="submit">{{ $a->is_active ? 'Disable' : 'Enable' }}</button></form></td></tr>
                @empty<tr><td colspan="5" class="text-center">No ACF logins yet.</td></tr>@endforelse
            </tbody></table>
        </section>
    </div>
</x-layouts.admin>
