@php use App\Support\Format; @endphp
<x-layouts.admin title="Scan voucher | Forest Inventory" heading="Scan voucher" subheading="Find a voucher by its code and mark it received at the Division">
    <div class="mx-auto max-w-2xl space-y-4">
        @if($errors->any())<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

        <form method="POST" action="{{ route('scan.lookup') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            @csrf
            <label class="form-label" for="code">Voucher code (scan or type)</label>
            <div class="flex gap-2">
                <input id="code" name="code" value="{{ $code }}" class="form-input h-12 text-lg" autocomplete="off" autofocus inputmode="text" placeholder="e.g. 1070021/0">
                <button class="primary-button h-12 px-5" type="submit">Find</button>
            </div>
            <p class="mt-2 text-xs text-slate-500">A barcode scanner types the code and presses Enter - the voucher opens below.</p>
        </form>

        @if($looked && ! $voucher)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">No voucher with the code <strong>{{ $code }}</strong> in this division and financial year.</div>
        @endif

        @if($voucher)
            @php($v = $voucher)
            @php($received = $v->received_at_division === 'Received')
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 p-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $v->range?->name ?? $v->range_name }} &middot; {{ $v->entry_type }} no. {{ $v->serial_number }}</p>
                        <h2 class="mt-0.5 text-lg font-bold text-slate-950">{{ $v->party_name ?: ($v->bene_full_name ?: '-') }}</h2>
                        <p class="text-sm text-slate-600">{{ $v->budget_code }} &middot; {{ $v->scheme }} &middot; bill {{ $v->bill_no ?: '-' }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $v->rejected_reason ? 'bg-red-100 text-red-800' : ($received ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">{{ $v->rejected_reason ? 'Rejected' : ($received ? 'Received' : 'Not received') }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 p-4 text-sm">
                    <div><dt class="text-xs text-slate-500">Payable</dt><dd class="font-semibold">{{ Format::inr($v->payable_total_amount) }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Net</dt><dd class="font-semibold">{{ Format::inr($v->net_amount) }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Advice no.</dt><dd class="font-semibold">{{ $v->advice_no ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Treasury status</dt><dd class="font-semibold">{{ $v->treasury_status ?: ($v->advice_no ? 'Pending' : '-') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Treasury voucher no.</dt><dd class="font-semibold">{{ $v->treasury_voucher_no ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Final voucher no.</dt><dd class="font-semibold">{{ $v->voucher_no_final ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Treasury approval date</dt><dd class="font-semibold">{{ $v->treasury_approval_date ? \Illuminate\Support\Carbon::parse($v->treasury_approval_date)->format('d-m-Y') : '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">ePayment code</dt><dd class="font-semibold">{{ $v->epayment_code ?: '-' }}</dd></div>
                </dl>
                @if($v->needs_recalculation)<p class="mx-4 mb-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Needs recalculation - the range must re-save it before it can be received.</p>@endif
                @if(auth()->user()->isDivision() && $received && $v->advice_no === null && ! $v->rejected_reason)
                    <div class="border-t border-slate-100 p-4"><form method="POST" action="{{ route('vouchers.unlock', $v) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Send this voucher back to the range for correction?')">@csrf
                    <input class="form-input min-h-8 w-72 py-1 text-xs" name="reason" placeholder="Reason for sending it back" required maxlength="500">
                    <button class="secondary-button min-h-8 border-amber-300 bg-amber-50 px-3 py-1 text-xs text-amber-900" type="submit">Unlock for correction</button></form></div>
                @endif
                @if(! $received && ! $v->rejected_reason && ! $v->needs_recalculation)
                    <form method="POST" action="{{ route('scan.mark') }}" class="border-t border-slate-100 p-4">@csrf
                        <input type="hidden" name="code" value="{{ $v->unique_code }}">
                        <button class="primary-button h-14 w-full text-base" type="submit" autofocus>Mark received at Division</button>
                    </form>
                @endif
            </section>
        @endif

        @if(session('status'))<p class="text-center text-sm font-semibold text-emerald-700">{{ session('status') }}</p>@endif

        @if($recent->isNotEmpty())
            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-800">Received in this session</h3>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">@foreach($recent as $r)<li class="flex justify-between py-1.5"><span>{{ $r->range?->name }} &middot; {{ $r->entry_type }} {{ $r->serial_number }} &middot; {{ $r->party_name }}</span><span class="text-slate-500">{{ $r->unique_code }}</span></li>@endforeach</ul>
            </section>
        @endif
    </div>
</x-layouts.admin>
