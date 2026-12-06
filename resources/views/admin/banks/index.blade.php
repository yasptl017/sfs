<x-layouts.admin title="Banks | Forest Inventory" heading="Banks" subheading="Cheque-issue-to names and special modes (Party Cheque / D.D.)">
    <div class="space-y-5">
        @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        <form class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('banks.store') }}">
            @csrf
            <h2 class="text-base font-semibold text-slate-950">Add bank</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div><label class="form-label" for="bank_name">Bank name</label><input id="bank_name" class="form-input" name="bank_name" value="{{ old('bank_name') }}" required></div>
                <div><label class="form-label" for="cheque_issue_to">Cheque issued to (blank = THE MANAGER &lt;BANK&gt;)</label><input id="cheque_issue_to" class="form-input" name="cheque_issue_to" value="{{ old('cheque_issue_to') }}"></div>
                <div><label class="form-label" for="special_mode">Special mode</label><select id="special_mode" class="form-select" name="special_mode"><option value="">None</option>@foreach($modes as $m)<option>{{ $m }}</option>@endforeach</select></div>
            </div>
            <button class="primary-button mt-4" type="submit">Add bank</button>
        </form>
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-emerald-100 px-5 py-4"><h2 class="font-semibold text-slate-950">{{ $banks->count() }} banks</h2>
                <form method="GET" class="flex gap-2"><input class="form-input min-h-9 py-1.5" type="search" name="q" value="{{ request('q') }}" placeholder="Search..."><button class="secondary-button min-h-9 px-3">Search</button></form></div>
            <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Bank</th><th>Cheque issued to</th><th>Special mode</th><th></th></tr></thead><tbody>
                @foreach($banks as $b)
                    <tr><form method="POST" action="{{ route('banks.update', $b) }}">@csrf @method('PUT')
                        <td><input class="form-input min-h-8 py-1" name="bank_name" value="{{ $b->bank_name }}" required></td>
                        <td><input class="form-input min-h-8 py-1" name="cheque_issue_to" value="{{ $b->cheque_issue_to }}"></td>
                        <td><select class="form-select min-h-8 py-1" name="special_mode"><option value="">None</option>@foreach($modes as $m)<option @selected($b->special_mode === $m)>{{ $m }}</option>@endforeach</select></td>
                        <td class="whitespace-nowrap"><button class="secondary-button min-h-8 px-3 py-1 text-xs" type="submit">Save</button></form>
                            <form method="POST" action="{{ route('banks.destroy', $b) }}" class="inline" onsubmit="return confirm('Delete {{ $b->bank_name }}?')">@csrf @method('DELETE')<button class="secondary-button min-h-8 px-3 py-1 text-xs text-red-700" type="submit">Delete</button></form></td>
                    </tr>
                @endforeach
            </tbody></table></div>
        </div>
    </div>
</x-layouts.admin>
