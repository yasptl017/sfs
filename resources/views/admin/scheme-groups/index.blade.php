<x-layouts.admin title="Scheme groups | Forest Inventory" heading="Scheme merge groups" subheading="Schemes shown together under one name in Form 35 and the Cash Book">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        <form method="POST" action="{{ route('scheme-groups.store') }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">@csrf
            <h2 class="text-base font-semibold text-slate-950">Create a group</h2>
            <p class="mt-1 text-sm text-slate-500">Pick two or more schemes (hold Ctrl to pick several). A scheme can be in one active group only.</p>
            <div class="mt-3 flex flex-wrap items-start gap-4"><div><label class="form-label">Display name</label><input name="name" class="form-input w-72" value="{{ old('name') }}" required></div>
                <div><label class="form-label">Schemes</label><select name="schemes[]" multiple size="8" class="form-select w-96" required>@foreach($schemes as $s)<option>{{ $s }}</option>@endforeach</select></div>
                <div class="pt-6"><button class="primary-button" type="submit">Create group</button></div></div>
        </form>
        @forelse($groups as $g)
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm {{ $g->is_active ? '' : 'opacity-70' }}">
                <div class="flex flex-wrap items-center justify-between gap-3"><h3 class="text-base font-semibold text-slate-950">{{ $g->name }} <span class="ml-2 rounded px-2 py-0.5 text-[11px] font-semibold {{ $g->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $g->is_active ? 'Active' : 'Inactive' }}</span></h3>
                    <form method="POST" action="{{ route('scheme-groups.update', $g->id) }}">@csrf @method('PUT')<input type="hidden" name="action" value="{{ $g->is_active ? 'deactivate' : 'activate' }}"><button class="secondary-button" type="submit">{{ $g->is_active ? 'Deactivate' : 'Reactivate' }}</button></form></div>
                <ul class="mt-2 list-disc pl-5 text-sm text-slate-700">@foreach($g->list as $s)<li>{{ $s }}</li>@endforeach</ul>
                <form method="POST" action="{{ route('scheme-groups.update', $g->id) }}" class="mt-3 flex flex-wrap items-start gap-3">@csrf @method('PUT')
                    <select name="schemes[]" multiple size="5" class="form-select w-96">@foreach($schemes as $s)<option @selected(in_array($s, $g->list, true))>{{ $s }}</option>@endforeach</select>
                    <div class="flex flex-col gap-2"><button class="secondary-button" name="action" value="extend" type="submit">Extend (add the picked schemes)</button><button class="secondary-button" name="action" value="replace" type="submit" onclick="return confirm('Replace the whole list with the picked schemes?')">Replace (use only the picked)</button></div>
                </form>
            </section>
        @empty<p class="text-sm text-slate-500">No groups yet.</p>@endforelse
    </div>
</x-layouts.admin>
