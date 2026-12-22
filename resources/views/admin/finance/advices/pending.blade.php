@php use App\Support\Format; @endphp
<x-layouts.admin title="Process bill | Forest Inventory" :heading="$receiveMode ? 'Receive vouchers' : 'Process bill (create advice)'" :subheading="$receiveMode ? 'Check the vouchers before recording receipt at Division.' : 'Select received vouchers and check the L.C. balance before creating advice.'">
    <div class="space-y-5">
        @if($errors->any())<div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        @php($selection = request()->only('range_id', 'payment_mode', 'entry_type'))
        <nav class="flex flex-wrap gap-2" aria-label="Bill processing">
            <a class="{{ $receiveMode ? 'primary-button' : 'secondary-button' }}" href="{{ route('division.advices.pending', $selection + ['received' => 0]) }}" @if($receiveMode) aria-current="step" @endif>1. Receive vouchers ({{ number_format($notReceived) }} total)</a>
            <a class="{{ $receiveMode ? 'secondary-button' : 'primary-button' }}" href="{{ route('division.advices.pending', $selection) }}" @unless($receiveMode) aria-current="step" @endunless>2. Ready to process</a>
            <a class="secondary-button" href="{{ route('division.advices.index') }}">3. Advices &amp; treasury</a>
        </nav>
        @if($receiveMode)
            <p class="text-sm text-slate-700">Select only vouchers received at the office. Marking them received locks normal editing. Then open <strong>Ready to process</strong>.</p>
        @else
            <p class="text-sm text-slate-700">Select one payment mode at a time. For IFMS choose Simple Receipt or Contingency. For SNA choose SNA. Each scheme and object class gets its own advice.</p>
        @endif

        <form method="GET" class="grid gap-3 rounded-lg border border-emerald-100 bg-white p-4 md:grid-cols-4">
            @if($receiveMode)<input type="hidden" name="received" value="0">@endif
            <div><label class="form-label" for="range_id">Range</label><select id="range_id" name="range_id" class="form-select"><option value="">All</option>@foreach($ranges as $r)<option value="{{ $r->id }}" @selected(($filters['range_id'] ?? '') == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="payment_mode">Payment mode</label><select id="payment_mode" name="payment_mode" class="form-select"><option value="">All</option>@foreach(['IFMS', 'SNA'] as $p)<option @selected(($filters['payment_mode'] ?? '') === $p)>{{ $p }}</option>@endforeach</select></div>
            <div><label class="form-label" for="entry_type">Entry type</label><select id="entry_type" name="entry_type" class="form-select"><option value="">All</option>@foreach(['Tender Entry', 'Free Entry', 'D.Wagers Salary', 'D.Wagers Arrears', 'Bene. Entry', 'WL Bene. Entry', 'B.T. Bill Entry'] as $t)<option @selected(($filters['entry_type'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
            <div class="flex items-end gap-3"><button class="primary-button" type="submit">Filter</button><a class="secondary-button" href="{{ route('division.advices.pending', $receiveMode ? ['received' => 0] : []) }}">Reset</a></div>
        </form>

        <x-list-bar :paginator="$vouchers" />
        <form method="POST" action="{{ $receiveMode ? route('division.advices.receive', $selection) : route('division.advices.store') }}" class="space-y-4">
            @csrf
            @if($receiveMode)
            <div class="flex flex-wrap items-center gap-4 rounded-lg border border-emerald-100 bg-white p-4"><span class="text-sm text-slate-600" id="selInfo" aria-live="polite">0 selected</span><button class="primary-button disabled:opacity-50" id="receiveBtn" type="submit">Mark selected as received</button></div>
            @else
            <div class="grid gap-4 rounded-lg border border-emerald-100 bg-white p-4 md:grid-cols-4">
                <div><label class="form-label" for="bill_type">Bill type *</label><select id="bill_type" name="bill_type" class="form-select" required><option value="">Choose bill type</option>@foreach($billTypes as $t)<option @selected(old('bill_type') === $t)>{{ $t }}</option>@endforeach</select></div>
                <div><label class="form-label" for="advice_date">Advice date *</label><input id="advice_date" name="advice_date" type="date" class="form-input" value="{{ old('advice_date', now()->toDateString()) }}" required></div>
                <div class="md:col-span-2"><label class="form-label" for="oo">Bill order outward no. *</label><input id="oo" name="bill_order_outward_no" class="form-input" value="{{ old('bill_order_outward_no') }}" required></div>
                <div class="md:col-span-4 flex flex-wrap items-center gap-4"><span class="text-sm text-slate-600" id="selInfo" aria-live="polite">0 selected</span><button class="primary-button disabled:opacity-50" id="createBtn" type="submit">Create advice(s) from selected vouchers</button></div>
                <p class="md:col-span-4 form-error empty:hidden" role="alert" id="selectionError"></p>
                <div class="md:col-span-4 hidden space-y-2 overflow-x-auto" id="selGroups"><p class="text-xs text-slate-500">One advice is made for each scheme and object class. L.C. in hand = L.C. issued - expenditure already approved by the treasury.</p><table class="data-table compact-data-table"><thead><tr><th>Scheme</th><th>Class</th><th class="text-right">Selected</th><th class="text-right">L.C. in hand</th><th>EDP code-wise</th></tr></thead><tbody id="selGroupRows"></tbody></table></div>
            </div>
            @endif
            <div class="overflow-x-auto rounded-lg border border-emerald-100 bg-white">
                <table class="data-table compact-data-table min-w-[70rem]">
                    <thead><tr><th><input type="checkbox" id="all" aria-label="Select all available vouchers on this page"></th><x-sort-th key="range" label="Range" /><x-sort-th key="type" label="Type" /><x-sort-th key="sr" label="Sr." /><x-sort-th key="bill_no" label="Bill no." /><x-sort-th key="month" label="Month" /><x-sort-th key="budget" label="Budget" /><x-sort-th key="party" label="Party" /><x-sort-th key="mode" label="Mode" /><x-sort-th key="payable" label="Payable" right /><x-sort-th key="net" label="Net" right /><th></th></tr></thead>
                    <tbody>
                        @forelse($vouchers as $v)
                            <tr><td><input type="checkbox" name="voucher_ids[]" value="{{ $v->id }}" data-pick data-mode="{{ $v->payment_mode }}" aria-label="Select {{ $v->range?->name }} {{ $v->entry_type }} Sr. {{ $v->serial_number }}" @checked(in_array($v->id, (array) old('voucher_ids', []))) @disabled($v->needs_recalculation) data-amt="{{ $v->payable_total_amount }}" data-scheme="{{ $v->scheme }}" data-class="{{ $v->class }}" data-edp="{{ $v->edp_code }}"></td><td>{{ $v->range?->name }}</td><td>{{ $v->entry_type }}</td><td>{{ $v->serial_number }}</td><td>{{ $v->bill_no ?: '-' }}</td><td>{{ $v->entry_month }}</td><td>{{ $v->budget_code }}</td>
                                <td class="max-w-[16rem] truncate">{{ $v->party_name }}@if($v->needs_recalculation) <span class="rounded bg-amber-100 px-1 text-xs font-semibold text-amber-800" title="The party's percentages changed - the range must re-save this voucher">needs recalculation</span>@endif</td><td>{{ $v->payment_mode }}</td><td class="text-right">{{ Format::inr($v->payable_total_amount) }}</td><td class="text-right">{{ Format::inr($v->net_amount) }}</td>
                                <td><a class="secondary-button min-h-7 px-2 py-0.5 text-[11px]" href="{{ route('vouchers.show', $v) }}" target="_blank">View</a></td></tr>
                        @empty
                            <tr><td colspan="12" class="text-center">{{ $receiveMode ? 'No vouchers are waiting to be received.' : 'Nothing is ready to be processed.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
        <x-list-pager :paginator="$vouchers" />
    </div>
    <script>
        const LC = @json($lcInHand);
        const money = (n) => n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const picks = () => [...document.querySelectorAll('[data-pick]:not(:disabled)')];
        const info = () => {
            const c = picks().filter((x) => x.checked);
            const el = document.getElementById('selInfo');
            el.textContent = c.length + ' selected - payable ' + money(c.reduce((s, x) => s + parseFloat(x.dataset.amt || 0), 0));
            const all = document.getElementById('all');
            all.checked = c.length > 0 && c.length === picks().length;
            all.indeterminate = c.length > 0 && !all.checked;
            const receive = document.getElementById('receiveBtn');
            if (receive) receive.disabled = !c.length;
            const box = document.getElementById('selGroups');
            if (!box) return;
            const g = {};
            c.forEach((x) => {
                const k = x.dataset.scheme + '|' + x.dataset.class;
                g[k] ??= { scheme: x.dataset.scheme, cls: x.dataset.class, total: 0, edp: {} };
                const a = parseFloat(x.dataset.amt || 0);
                g[k].total += a;
                const e = x.dataset.edp || '-';
                g[k].edp[e] = (g[k].edp[e] || 0) + a;
            });
            let blocked = false;
            const rows = Object.keys(g).sort().map((k) => {
                const hand = LC[k] ?? 0;
                const over = g[k].total > hand + 0.004;
                blocked = blocked || over;
                const edp = Object.keys(g[k].edp).sort().map((e) => e + ': ' + money(g[k].edp[e])).join(' | ');
                return '<tr class="' + (over ? 'bg-red-50 text-red-800 font-semibold' : '') + '"><td>' + g[k].scheme + '</td><td>' + g[k].cls + '</td><td class="text-right">' + money(g[k].total) + '</td><td class="text-right">' + money(hand) + (over ? ' - NOT ENOUGH' : '') + '</td><td>' + edp + '</td></tr>';
            });
            document.getElementById('selGroupRows').innerHTML = rows.join('');
            box.classList.toggle('hidden', rows.length === 0);
            const btn = document.getElementById('createBtn');
            const bill = document.getElementById('bill_type').value;
            const sna = c.some(x => x.dataset.mode === 'SNA');
            const other = c.some(x => x.dataset.mode !== 'SNA');
            let error = '';
            if (sna && other) error = 'Select SNA vouchers separately from other payment modes.';
            else if (sna && bill && bill !== 'SNA') error = 'Choose SNA for the selected vouchers.';
            else if (other && bill === 'SNA') error = 'Choose Simple Receipt or Contingency for these vouchers.';
            else if (blocked) error = 'The selection exceeds the L.C. in hand. Review the totals below.';
            document.getElementById('selectionError').textContent = error;
            btn.disabled = !c.length || Boolean(error);
        };
        document.getElementById('all').addEventListener('change', (e) => { picks().forEach((x) => x.checked = e.target.checked); info(); });
        document.addEventListener('change', (e) => { if (e.target.matches('[data-pick], #bill_type')) info(); });
        info();
    </script>
</x-layouts.admin>
