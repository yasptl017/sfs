<x-layouts.admin title="Dashboard | Forest Inventory" heading="Forest Department Dashboard" subheading="{{ $user->isAdmin() ? 'Administration and reports' : 'Vouchers, registrations and reports' }}">
    <div class="space-y-6">

        @if($overLimit->isNotEmpty())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <strong>{{ $overLimit->count() }} {{ $overLimit->count() === 1 ? 'party is' : 'parties are' }} over the yearly payment limit:</strong>
                {{ $overLimit->take(3)->pluck('party_name')->implode(', ') }}{{ $overLimit->count() > 3 ? ' and more' : '' }}.
                <a class="font-semibold underline" href="{{ route('party-limits.index', ['status' => 'Over limit']) }}">Review and update limits</a>
            </div>
        @endif

        @if($user->isRange() || $user->isDivision())
            <section class="space-y-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm" aria-label="Daily work">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-950">Find a voucher</h2>
                    <span class="text-sm text-slate-600">{{ $user->name }} &middot; {{ \App\Support\CurrentFinancialYear::model()->code }}</span>
                </div>
                <form action="{{ route('vouchers.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input class="form-input w-full sm:flex-1" type="search" name="q" aria-label="Voucher serial number, party, bill or advice" placeholder="Sr. no., party, bill or advice">
                    <button class="primary-button" type="submit">Find voucher</button>
                    <a class="secondary-button" href="{{ route('vouchers.index') }}">All Vouchers</a>
                </form>
                <div class="flex flex-wrap items-center gap-2">
                    <a class="secondary-button" href="#startEntry">New voucher</a>
                    @if($user->isDivision())
                        <a class="secondary-button" href="{{ route('division.advices.pending', ['received' => 0]) }}">Receive vouchers</a>
                        <a class="secondary-button" href="{{ route('division.advices.pending') }}">Process bill</a>
                        <a class="secondary-button" href="{{ route('division.advices.index') }}">Find advice or record treasury result</a>
                    @endif
                    <a class="secondary-button" href="{{ route('reports.index') }}">Reports &amp; printouts</a>
                </div>
            </section>
        @endif
        <x-dashboard-search :user="$user" />

        @if($user->isDivision() || $user->isRange())
            <section id="startEntry" class="scroll-mt-20 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-200 bg-gradient-to-r from-emerald-50/80 via-white to-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-emerald-100 bg-white text-emerald-700 shadow-sm">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h6M10 13h6M10 17h6"/></svg>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-950">Start an entry</h2>
                            <p class="mt-1 text-sm text-slate-600">New vouchers are saved for {{ $user->name }}. Check the financial year above before starting.</p>
                        </div>
                    </div>
                    @if($user->isDivision())
                        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-100 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            {{ $rangeCount }} {{ \Illuminate\Support\Str::plural('range', $rangeCount) }} under this Division
                        </span>
                    @endif
                </div>

                <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-2">
                    <section class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <div class="mb-3 flex items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-emerald-100 text-emerald-800">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h6M9 17h4"/></svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Voucher Entry</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Choose the entry type on your paperwork.</p>
                            </div>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <a class="dashboard-entry-link" href="{{ route('finance.tender-entries.create') }}">Tender Entry</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.free-entries.create') }}">Free Entry</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.d-wager-salary-entries.create') }}">D. Wagers Salary</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.d-wager-arrears-entries.create') }}">D. Wagers Arrears</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.wl-beneficiary-entries.create') }}">WL Beneficiary Entry</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.sf-beneficiary-entries.create') }}">SF Beneficiary Entry</a>
                            <a class="dashboard-entry-link sm:col-span-2" href="{{ route('finance.bt-bill-entries.create') }}">B.T. Bill Entry</a>
                        </div>
                    </section>

                    <section class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <div class="mb-3 flex items-start gap-3">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-emerald-100 text-emerald-800">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Registration Entry</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Check for an existing code before registering a new payee.</p>
                            </div>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <a class="dashboard-entry-link" href="{{ route('finance.registration.parties.index') }}">Party Registration</a>
                            <a class="dashboard-entry-link" href="{{ route('finance.registration.wl-beneficiaries.index') }}">WL Beneficiary Registration</a>
                            <a class="dashboard-entry-link sm:col-span-2" href="{{ route('finance.registration.sf-beneficiaries.index') }}">SF Beneficiary Registration</a>
                        </div>
                    </section>
                </div>
            </section>
        @elseif($user->isAdmin())
            <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-950">Division administration</h2>
                    <p class="mt-1 text-sm text-slate-600">Manage the division accounts that use this system.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm text-slate-600"><strong class="text-slate-950">{{ $divisionCount }}</strong> {{ \Illuminate\Support\Str::plural('division', $divisionCount) }}</span>
                    <a href="{{ route('admin.divisions.index') }}" class="primary-button inline-flex items-center gap-2">
                        Manage divisions
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </section>
        @endif

        <!-- Office profile and letterhead -->
        <div class="rounded-xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-white to-stone-50 p-5 shadow-sm">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="h-16 w-16 rounded-xl border-2 border-emerald-600/30 bg-white p-1 flex items-center justify-center shadow-sm shrink-0 overflow-hidden">
                        <img src="{{ $profile->logo_url }}" alt="Office Logo" class="max-h-full max-w-full object-contain">
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-base sm:text-lg font-black text-slate-950 truncate">
                                {{ $profile->display_name }}
                            </h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $profile->hasCustomLogo() ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                {{ $profile->hasCustomLogo() ? 'Custom Logo' : 'Official Emblem' }}
                            </span>
                        </div>
                        <p class="text-xs font-bold text-emerald-900">
                            {{ $profile->display_name_gujarati }}
                        </p>
                        <p class="text-xs text-slate-600 flex items-center gap-3 flex-wrap pt-0.5">
                            @if($profile->formatted_address)
                                <span class="flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd" /></svg>
                                    {{ $profile->formatted_address }}
                                </span>
                            @endif
                            @if($profile->officer_name)
                                <span class="font-semibold text-slate-900">
                                    • Officer: <strong>{{ $profile->officer_name }}</strong> ({{ $profile->display_designation }})
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="shrink-0">
                    <a href="{{ route('office-profile.edit') }}" class="secondary-button text-xs font-bold py-2 px-3.5 flex items-center gap-1.5 shadow-sm">
                        <svg class="h-4 w-4 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        <span>Edit Profile &amp; Logo</span>
                    </a>
                </div>
            </div>
        </div>

        @if($user->isDivision() || $user->isRange())
        <!-- Report and operations workspaces -->
        <div class="space-y-3">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-950">Report workspaces</h2>
                    <p class="mt-1 text-sm text-slate-600">Open statutory statements and financial summaries.</p>
                </div>
                @if($user->isDivision() || $user->isRange())
                    <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1 self-start text-sm font-semibold text-emerald-700 hover:text-emerald-900 sm:self-auto">
                        Browse all reports <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
            </div>

            @if($user->isDivision())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('division.monthly-reports.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5"/><path d="M4 6h12l-1 4 1 4H4"/><path d="M8 19h12"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Monthly Reports (Form 53 &amp; D-36)</h4>
                        <p class="text-xs text-slate-500 mt-1">6 Demand groups, progressive totals &amp; treasury reconciliation</p>
                    </a>

                    <a href="{{ route('division.summary-reports.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 9l-5 5-4-4-3 3"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Grant Summary (10-Col Matrix)</h4>
                        <p class="text-xs text-slate-500 mt-1">Sanctioned vs Released vs Progressive expenditure abstract</p>
                    </a>

                    <a href="{{ route('division.final-voucher-cashbook.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Final Vouchers &amp; Cashbook</h4>
                        <p class="text-xs text-slate-500 mt-1">Form 35, Debit/Credit Cash Book, Title A4 &amp; Sticker A5</p>
                    </a>

                    <a href="{{ route('division.bill-advice-reports.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Bill / Advice Reports (Form 63)</h4>
                        <p class="text-xs text-slate-500 mt-1">CMP bank transfers, DBT beneficiaries &amp; daily wager payslips</p>
                    </a>
                </div>
            @elseif($user->isRange())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('finance.voucher-print.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Voucher Print (Form No. 35)</h4>
                        <p class="text-xs text-slate-500 mt-1">Range primary vouchers with items &amp; contractor certificate</p>
                    </a>

                    <a href="{{ route('finance.abstract-print.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5"/><path d="M4 6h12l-1 4 1 4H4"/><path d="M8 19h12"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Abstract Print (Summary)</h4>
                        <p class="text-xs text-slate-500 mt-1">Docket expenditure breakdown by subhead &amp; object class</p>
                    </a>

                    <a href="{{ route('finance.work-order-print.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Work Order Print</h4>
                        <p class="text-xs text-slate-500 mt-1">Formal sanctioned work orders with rates &amp; specifications</p>
                    </a>

                    <a href="{{ route('finance.vavetar-register.index') }}" class="dashboard-launch-card group">
                        <div class="flex items-center justify-between pb-2">
                            <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">Open &rarr;</span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 group-hover:text-emerald-950">Vavetar Register</h4>
                        <p class="text-xs text-slate-500 mt-1">Plantation daily activity log &amp; target vs achievement matrix</p>
                    </a>
                </div>
            @endif
        </div>
        @endif

        <!-- 5. Recent Range Accounts and Help -->
        <div class="grid gap-4 {{ $user->isDivision() ? 'xl:grid-cols-[1.35fr_.65fr]' : 'xl:grid-cols-1' }}">
            @if($user->isDivision())
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/50 px-5 py-4">
                        <div>
                            <h2 class="font-bold text-slate-900">Recent range accounts</h2>
                            <p class="text-xs text-slate-500">The latest range logins created by your Division.</p>
                        </div>
                        <a class="secondary-button shrink-0 text-xs" href="{{ route('ranges.index') }}">Manage ranges</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Range Name</th>
                                    <th>Username</th>
                                    <th>Created Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentRanges as $range)
                                    <tr>
                                        <td class="font-bold text-slate-900">{{ $range->name }}</td>
                                        <td class="font-mono font-semibold text-emerald-800">{{ $range->username }}</td>
                                        <td>{{ $range->created_at->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-6 text-center text-sm text-slate-500">No range accounts created yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm space-y-3">
                <h3 class="font-bold text-slate-900 text-sm">Office help</h3>
                <div class="space-y-2.5 text-xs">
                    <div class="rounded-lg bg-emerald-50 p-3 text-emerald-900 space-y-1">
                        <p class="font-bold">Before printing</p>
                        <p class="text-emerald-800 leading-relaxed">
                            Check the office, financial year and reporting month. For monthly expenditure, use the treasury approval month.
                        </p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 text-slate-800 space-y-1">
                        <p class="font-bold text-slate-900">Need to update letterhead?</p>
                        <p class="text-slate-600 leading-relaxed">
                            Click <a href="{{ route('office-profile.edit') }}" class="text-emerald-700 underline font-semibold">Office Profile &amp; Logo</a> to update officer in-charge, address, or custom division emblem.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-layouts.admin>
