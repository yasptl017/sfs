<x-layouts.admin title="Financial years & subscriptions | Forest Inventory" heading="Financial years & subscriptions" subheading="Open the next year, record the yearly subscription fee of the offices, grace period">
    <div class="space-y-5">
        @if($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        {{-- years --}}
        <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
            <div class="border-b border-emerald-100 px-5 py-4"><h2 class="font-semibold text-slate-950">Financial years</h2>
                <p class="mt-1 text-sm text-slate-500">The current year is the default for everybody (each user can still switch in the header). Years opened here can require a paid subscription; until the grace date (normally 30 April) every office may work.</p></div>
            <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Year</th><th>Period</th><th>Current</th><th>Subscription</th><th>Grace until</th><th>Fee / office</th><th>Opened</th><th class="text-right">Settings</th></tr></thead><tbody>
                @foreach($years as $y)
                    <tr class="{{ $year && $y->id === $year->id ? 'bg-emerald-50/50' : '' }}">
                        <td><a class="font-semibold text-emerald-800 underline" href="{{ route('admin.years.index', ['year' => $y->id]) }}">{{ $y->code }}</a></td>
                        <td>{{ $y->starts_on?->format('d M Y') }} - {{ $y->ends_on?->format('d M Y') }}</td>
                        <td>{{ $y->is_current ? 'Yes' : '' }}</td>
                        <td>{{ $y->subscription_required ? 'Required' : 'Free' }}</td>
                        <td>{{ $y->subscription_required ? \App\Support\YearSubscription::graceUntil($y)->format('d M Y') : '-' }}</td>
                        <td>{{ $y->subscription_fee !== null ? \App\Support\Format::inr($y->subscription_fee) : '-' }}</td>
                        <td>{{ $y->opened_at?->format('d M Y') ?? 'before this facility' }}</td>
                        <td class="text-right">
                            <details><summary class="secondary-button cursor-pointer list-none">Edit</summary>
                                <form class="mt-2 w-80 space-y-2 rounded-lg border border-emerald-100 bg-white p-3 text-left shadow" method="POST" action="{{ route('admin.years.update', $y) }}">
                                    @csrf @method('PUT')
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="subscription_required" value="1" @checked($y->subscription_required)> Subscription required</label>
                                    <div><label class="form-label">Fee per office (Rs)</label><input class="form-input" type="number" step="0.01" min="0" name="subscription_fee" value="{{ $y->subscription_fee }}"></div>
                                    <div><label class="form-label">Grace period until</label><input class="form-input" type="date" name="grace_until" value="{{ $y->grace_until?->format('Y-m-d') ?? \App\Support\YearSubscription::graceUntil($y)->format('Y-m-d') }}"></div>
                                    @unless($y->is_current)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="make_current" value="1"> Make this the current year</label>@endunless
                                    <button class="primary-button" type="submit">Save</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @endforeach
            </tbody></table></div>
        </div>

        {{-- open next year --}}
        <form class="rounded-lg border border-emerald-100 bg-white p-5 shadow-sm" method="POST" action="{{ route('admin.years.open') }}" onsubmit="return confirm('Open financial year {{ $nextCode }}?')">
            @csrf
            <h2 class="text-base font-semibold text-slate-950">Open the next year: {{ $nextCode }}</h2>
            <p class="mt-1 text-sm text-slate-500">Creates the year (1 April - 31 March). Vouchers, allotments, L.C. and other yearly entries always start empty; the registers ticked below are copied from the latest year. Nothing of the earlier years changes.</p>
            <div class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($registers as $key => [$label, $table])
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="carry[]" value="{{ $key }}" @checked(in_array($key, ['budget_codes', 'places', 'parties', 'd_wagers', 'sf_beneficiaries', 'wl_beneficiaries', 'lookups'], true))> {{ $label }}</label>
                @endforeach
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="subscription_required" value="1" checked> Offices must pay the yearly subscription</label>
                <div><label class="form-label" for="fee">Fee per office (Rs)</label><input id="fee" class="form-input" type="number" step="0.01" min="0" name="subscription_fee"></div>
                <div><label class="form-label" for="grace">Grace period until (default 30 April)</label><input id="grace" class="form-input" type="date" name="grace_until"></div>
            </div>
            <button class="primary-button mt-5" type="submit">Open {{ $nextCode }}</button>
        </form>

        @if($year)
            {{-- subscriptions of the selected year --}}
            <div class="rounded-lg border border-emerald-100 bg-white shadow-sm">
                <div class="border-b border-emerald-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-950">Subscriptions {{ $year->code }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        @if($year->subscription_required)
                            Grace period until {{ $graceUntil->format('d M Y') }}. After it, an office without a recorded payment can view and print but cannot enter or change data. A payment for a division covers the division office and all its ranges; a payment for "all offices" covers everybody.
                        @else
                            This year does not require a subscription (everybody may work).
                        @endif
                    </p>
                </div>
                <div class="grid gap-5 p-5 lg:grid-cols-2">
                    <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Office</th><th>Type</th><th>Status</th></tr></thead><tbody>
                        @foreach($offices as $o)
                            @php $st = $status[$o->id] ?? ''; @endphp
                            <tr><td>{{ $o->name }}</td><td>{{ ucfirst($o->role) }}</td>
                                <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ ['paid' => 'bg-emerald-100 text-emerald-800', 'not_required' => 'bg-slate-100 text-slate-700', 'grace' => 'bg-amber-100 text-amber-800', 'blocked' => 'bg-rose-100 text-rose-800'][$st] ?? '' }}">
                                    {{ ['paid' => 'Paid', 'not_required' => 'Free year', 'grace' => 'Not paid - in grace period', 'blocked' => 'Not paid - read only'][$st] ?? $st }}</span></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="space-y-4">
                        <form class="space-y-3 rounded-lg border border-emerald-100 p-4" method="POST" action="{{ route('admin.years.pay', $year) }}">
                            @csrf
                            <h3 class="font-semibold text-slate-900">Record a payment</h3>
                            <div><label class="form-label">Paid for</label>
                                <select class="form-select" name="scope" required>
                                    <option value="office">One office (range or division office)</option>
                                    <option value="division">A division (division office + all its ranges)</option>
                                    <option value="all">All offices</option>
                                </select></div>
                            <div><label class="form-label">Office / division (not needed for "all offices")</label>
                                <select class="form-select" name="office_id"><option value="">-</option>
                                    @foreach($offices as $o)<option value="{{ $o->id }}">{{ $o->name }} ({{ $o->role }})</option>@endforeach
                                </select></div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div><label class="form-label">Amount (Rs)</label><input class="form-input" type="number" step="0.01" min="0" name="amount" value="{{ $year->subscription_fee }}"></div>
                                <div><label class="form-label">Paid on</label><input class="form-input" type="date" name="paid_on" value="{{ now()->format('Y-m-d') }}" required></div>
                                <div><label class="form-label">Receipt no.</label><input class="form-input" name="receipt_no"></div>
                            </div>
                            <div><label class="form-label">Remarks</label><input class="form-input" name="remarks"></div>
                            <button class="primary-button" type="submit">Record payment</button>
                        </form>
                        <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Paid on</th><th>For</th><th>Amount</th><th>Receipt</th><th></th></tr></thead><tbody>
                            @forelse($payments as $p)
                                <tr><td>{{ \Illuminate\Support\Carbon::parse($p->paid_on)->format('d M Y') }}</td>
                                    <td>{{ $p->scope === 'all' ? 'All offices' : ($p->scope === 'division' ? 'Division: '.$p->office_name.' (+ its ranges)' : $p->office_name) }}</td>
                                    <td>{{ $p->amount !== null ? \App\Support\Format::inr($p->amount) : '-' }}</td><td>{{ $p->receipt_no }}</td>
                                    <td class="text-right"><form method="POST" action="{{ route('admin.years.payments.destroy', [$year, $p->id]) }}" onsubmit="return confirm('Remove this payment?')">@csrf @method('DELETE')<button class="secondary-button" type="submit">Remove</button></form></td></tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-slate-500">No payments recorded.</td></tr>
                            @endforelse
                        </tbody></table></div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
