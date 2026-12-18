<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Forest Inventory' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/list-tools.css') }}?v={{ @filemtime(public_path('css/list-tools.css')) }}">
    <script src="{{ asset('js/list-tools.js') }}?v={{ @filemtime(public_path('js/list-tools.js')) }}" defer></script>
</head>
<body class="text-slate-900 antialiased">
    <div id="adminShell" class="admin-shell min-h-screen">
        <aside id="sidebar" class="sidebar border-r border-emerald-100 bg-white/95 shadow-sm">
            <div class="flex h-16 items-center gap-3 border-b border-emerald-100 px-4">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-emerald-700 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 3v18M6 8c2.5 0 4.5-1.5 6-5 1.5 3.5 3.5 5 6 5-1 4-3 6-6 6s-5-2-6-6Z"/>
                    </svg>
                </div>
                <div class="brand-copy min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-950">Forest Inventory</p>
                    <p class="truncate text-xs text-slate-500">Department Management</p>
                </div>
            </div>

            <nav class="sidebar-nav space-y-1 px-3 py-4">
                @if(auth()->user()->isAcf())
                    <a class="nav-link active" href="{{ route('acf.index') }}" title="Verify vouchers">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 13l4 4L19 7"/></svg>
                        <span>Verify vouchers</span>
                    </a>
                @elseif(auth()->user()->isScanner())
                    <a class="nav-link active" href="{{ route('scan.index') }}" title="Scan voucher">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M7 12h10"/></svg>
                        <span>Scan voucher</span>
                    </a>
                @else
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
                    <span>Dashboard</span>
                </a>

                <a class="nav-link {{ request()->routeIs('vouchers.*') ? 'active' : '' }}" href="{{ route('vouchers.index') }}" title="All Vouchers">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg>
                    <span>All Vouchers</span>
                </a>
                @if(auth()->user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('reports.position') ? 'active' : '' }}" href="{{ route('reports.position') }}" title="Allotment vs Expenditure">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                    <span>Allotment vs Expenditure</span>
                </a>
                @endif

                @php($regMenu = collect(config('registers'))->filter(fn ($d) => in_array(auth()->user()->role, $d['roles'], true))->groupBy('group', true))
                <details class="nav-group" @if(request()->routeIs('registers.*')) open @endif>
                    <summary class="nav-link" title="Registers & Rates">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5h16M4 12h16M4 19h16"/><path d="M8 3v4M8 10v4M8 17v4"/></svg>
                        <span>Registers &amp; Rates</span>
                        <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </summary>
                    <div class="nav-submenu">
                        <a class="{{ request()->routeIs('registers.home') ? 'active' : '' }}" href="{{ route('registers.home') }}">All registers (overview)</a>
                        @foreach($regMenu as $regGroup => $regItems)
                            <div class="px-3 pt-2 text-[10px] font-semibold uppercase tracking-wide opacity-60">{{ $regGroup }}</div>
                            @foreach($regItems as $regKey => $regDef)
                                <a class="{{ request()->route('key') === $regKey && request()->routeIs('registers.*') ? 'active' : '' }}" href="{{ route('registers.index', $regKey) }}">{{ $regDef['title'] }}</a>
                            @endforeach
                        @endforeach
                    </div>
                </details>

                @if(auth()->user()->isAdmin())
                    <a class="nav-link {{ request()->routeIs('admin.divisions.*') ? 'active' : '' }}" href="{{ route('admin.divisions.index') }}" title="Divisions">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/><path d="M8 10h.01M16 10h.01"/></svg>
                        <span>Divisions</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.budget-codes.*') ? 'active' : '' }}" href="{{ route('admin.budget-codes.index') }}" title="Budget Codes">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M4 9h16M9 4v16"/></svg>
                        <span>Budget Codes</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.years.*') ? 'active' : '' }}" href="{{ route('admin.years.index') }}" title="Financial years & subscriptions">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                        <span>Years & subscriptions</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.role-switches.*') ? 'active' : '' }}" href="{{ route('admin.role-switches.index') }}" title="Role switch log">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M21 3l-7 7"/><path d="M8 21H3v-5"/><path d="M3 21l7-7"/></svg>
                        <span>Role switch log</span>
                    </a>
                @endif

                @if(auth()->user()->isDivision() || auth()->user()->isRange())
                    <details class="nav-group" {{ request()->routeIs('reports.*') || request()->routeIs('rfs.budget') || request()->routeIs('division.monthly-reports.*') || request()->routeIs('division.summary-reports.*') || request()->routeIs('division.wing-report.*') || request()->routeIs('division.final-voucher-cashbook.*') || request()->routeIs('finance.voucher-print.*') || request()->routeIs('finance.abstract-print.*') || request()->routeIs('finance.work-order-print.*') || request()->routeIs('finance.sor-limit-report.*') || request()->routeIs('finance.vavetar-register.*') ? 'open' : '' }}>
                        <summary class="nav-link" title="Reports &amp; Statements">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5"/><path d="M4 6h12l-1 4 1 4H4"/><path d="M8 19h12"/></svg>
                            <span>Reports &amp; Statements</span>
                            <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </summary>
                        <div class="nav-submenu">
                            <a class="{{ request()->routeIs('reports.index', 'reports.live.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">All Reports Catalogue</a>
                            <a class="{{ request()->routeIs('reports.position') ? 'active' : '' }}" href="{{ route('reports.position') }}">Allotment vs Expenditure</a>
                            @if(auth()->user()->isRange())
                                <a class="{{ request()->routeIs('finance.voucher-print.*') ? 'active' : '' }}" href="{{ route('finance.voucher-print.index') }}">Voucher Print</a>
                                <a class="{{ request()->routeIs('finance.abstract-print.*') ? 'active' : '' }}" href="{{ route('finance.abstract-print.index') }}">Abstract Print</a>
                                <a class="{{ request()->routeIs('finance.work-order-print.*') ? 'active' : '' }}" href="{{ route('finance.work-order-print.index') }}">Work Order Print</a>
                                <a class="{{ request()->routeIs('finance.sor-limit-report.*') ? 'active' : '' }}" href="{{ route('finance.sor-limit-report.index') }}">SOR Limit Report</a>
                                <a class="{{ request()->routeIs('finance.vavetar-register.*') ? 'active' : '' }}" href="{{ route('finance.vavetar-register.index') }}">Vavetar Register</a>
                            @endif
                            @if(auth()->user()->isDivision())
                                <a class="{{ request()->routeIs('reports.centre') ? 'active' : '' }}" href="{{ route('reports.centre') }}">Reports Centre</a>
                                <a class="{{ request()->routeIs('division.monthly-reports.*') ? 'active' : '' }}" href="{{ route('division.monthly-reports.index') }}">Monthly Reports</a>
                                <a class="{{ request()->routeIs('division.wing-report.*') ? 'active' : '' }}" href="{{ route('division.wing-report.index') }}">Wing-wise Report</a>
                                <a class="{{ request()->routeIs('division.summary-reports.*') ? 'active' : '' }}" href="{{ route('division.summary-reports.index') }}">Summary Reports</a>
                                <a class="{{ request()->routeIs('division.final-voucher-cashbook.*') ? 'active' : '' }}" href="{{ route('division.final-voucher-cashbook.index') }}">Final Voucher Nos. &amp; Form No. 35 &amp; Cashbook</a>
                            @endif
                        </div>
                    </details>
                    <a class="nav-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}" href="{{ route('vehicles.index') }}" title="Vehicles">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 16V11l2-5h14l2 5v5"/><path d="M3 16h18M7 16v2M17 16v2"/><circle cx="7.5" cy="12.5" r=".5"/><circle cx="16.5" cy="12.5" r=".5"/></svg>
                        <span>Vehicles</span>
                    </a>
                @endif
                @if(auth()->user()->isDivision())
                    <a class="nav-link {{ request()->routeIs('ranges.*') ? 'active' : '' }}" href="{{ route('ranges.index') }}" title="Ranges">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5"/><path d="M4 6h12l-1 4 1 4H4"/><path d="M8 19h12"/></svg>
                        <span>Ranges</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('banks.*') ? 'active' : '' }}" href="{{ route('banks.index') }}" title="Banks">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10l9-6 9 6"/><path d="M5 10v8M10 10v8M14 10v8M19 10v8M3 20h18"/></svg>
                        <span>Banks</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('scan.*') ? 'active' : '' }}" href="{{ route('scan.index') }}" title="Scan voucher">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M7 12h10"/></svg>
                        <span>Scan voucher</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('division-settings.*') ? 'active' : '' }}" href="{{ route('division-settings.index') }}" title="Division settings">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>
                        <span>Division settings</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('districts.*') ? 'active' : '' }}" href="{{ route('districts.index') }}" title="Districts & talukas">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s7-5.4 7-12a7 7 0 1 0-14 0c0 6.6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg>
                        <span>Districts & talukas</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('scheme-groups.*') ? 'active' : '' }}" href="{{ route('scheme-groups.index') }}" title="Scheme groups">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 17.5h7M17.5 14v7"/></svg>
                        <span>Scheme groups</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('party-limits.*') ? 'active' : '' }}" href="{{ route('party-limits.index') }}" title="Party limits">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                        <span>Party limits</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('scanner-logins.*') ? 'active' : '' }}" href="{{ route('scanner-logins.index') }}" title="Scanner logins">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <span>Scanner logins</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('range-locations.*') ? 'active' : '' }}" href="{{ route('range-locations.index') }}" title="Range Locations">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s7-5.4 7-12a7 7 0 1 0-14 0c0 6.6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></svg>
                        <span>Range Locations</span>
                    </a>
                @endif

                @if(auth()->user()->isDivision())
                    <div class="nav-section-title">Division Finance System</div>

                    <details class="nav-group" {{ request()->routeIs('division.process-bill.*') || request()->routeIs('division.gst-challan.*') || request()->routeIs('division.bill-advice-reports.*') || request()->routeIs('division.treasury-details.*') || request()->routeIs('division.change-bill-order-no.*') || request()->routeIs('division.delete-advice.*') ? 'open' : '' }}>
                        <summary class="nav-link" title="Bill / Advice"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg><span>Bill / Advice</span><svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></summary>
                        <div class="nav-submenu"><a class="{{ request()->routeIs('division.process-bill.*') ? 'active' : '' }}" href="{{ route('division.process-bill.index') }}">Process Bill (Advice)</a><a class="{{ request()->routeIs('division.gst-challan.*') ? 'active' : '' }}" href="{{ route('division.gst-challan.index') }}">Update GST Challan No.</a><a class="{{ request()->routeIs('division.bill-advice-reports.*') ? 'active' : '' }}" href="{{ route('division.bill-advice-reports.index') }}">Bill / Advice Reports</a><a class="{{ request()->routeIs('division.treasury-details.*') ? 'active' : '' }}" href="{{ route('division.treasury-details.index') }}">Add Treasury Details</a><a class="{{ request()->routeIs('division.change-bill-order-no.*') ? 'active' : '' }}" href="{{ route('division.change-bill-order-no.index') }}">Change Bill No. and Order No.</a><a class="{{ request()->routeIs('division.delete-advice.*') ? 'active' : '' }}" href="{{ route('division.delete-advice.index') }}">Delete Advice</a></div>
                    </details>

                    <details class="nav-group" open>
                        <summary class="nav-link" title="Entry"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span>Entry</span><svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></summary>
                        <div class="nav-submenu"><a class="{{ request()->routeIs('division.parties.*') ? 'active' : '' }}" href="{{ route('division.parties.index') }}">Tender Party Registration</a><a class="{{ request()->routeIs('division.cash-accounts.*') ? 'active' : '' }}" href="{{ route('division.cash-accounts.index') }}">Cash Account</a><a class="{{ request()->routeIs('division.allotments-from-circle.*') ? 'active' : '' }}" href="{{ route('division.allotments-from-circle.index') }}">Allotment from Circle</a><a class="{{ request()->routeIs('division.allotments-to-range.*') ? 'active' : '' }}" href="{{ route('division.allotments-to-range.create') }}">Allotment to Range</a><a class="{{ request()->routeIs('division.allotment-adjustments.*') ? 'active' : '' }}" href="{{ route('division.allotment-adjustments.index') }}">Allotment Adjustment</a><a class="{{ request()->routeIs('division.lc-entries.*') ? 'active' : '' }}" href="{{ route('division.lc-entries.index') }}">LC Entry</a></div>
                    </details>

                    <details class="nav-group" {{ request()->routeIs('finance.tender-entries.*') || request()->routeIs('finance.free-entries.*') || request()->routeIs('finance.d-wager-salary-entries.*') || request()->routeIs('finance.d-wager-arrears-entries.*') || request()->routeIs('finance.wl-beneficiary-entries.*') || request()->routeIs('finance.sf-beneficiary-entries.*') || request()->routeIs('finance.bt-bill-entries.*') ? 'open' : '' }}>
                        <summary class="nav-link" title="Voucher Entry"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h6M9 17h4"/></svg><span>Voucher Entry</span><svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></summary>
                        <div class="nav-submenu">
                            <a class="{{ request()->routeIs('finance.tender-entries.*') ? 'active' : '' }}" href="{{ route('finance.tender-entries.index') }}">Tender Entry</a>
                            <a class="{{ request()->routeIs('finance.free-entries.*') ? 'active' : '' }}" href="{{ route('finance.free-entries.index') }}">Free Entry</a>
                            <a class="{{ request()->routeIs('finance.d-wager-salary-entries.*') ? 'active' : '' }}" href="{{ route('finance.d-wager-salary-entries.index') }}">D. Wagers Salary</a>
                            <a class="{{ request()->routeIs('finance.d-wager-arrears-entries.*') ? 'active' : '' }}" href="{{ route('finance.d-wager-arrears-entries.index') }}">D. Wagers Arrears</a>
                            <a class="{{ request()->routeIs('finance.wl-beneficiary-entries.*') ? 'active' : '' }}" href="{{ route('finance.wl-beneficiary-entries.index') }}">WL Beneficiary Entry</a>
                            <a class="{{ request()->routeIs('finance.sf-beneficiary-entries.*') ? 'active' : '' }}" href="{{ route('finance.sf-beneficiary-entries.index') }}">SF Beneficiary Entry</a>
                            <a class="{{ request()->routeIs('finance.bt-bill-entries.*') ? 'active' : '' }}" href="{{ route('finance.bt-bill-entries.index') }}">B.T. Bill Entry</a>
                        </div>
                    </details>

                    <details class="nav-group" {{ request()->routeIs('finance.registration.parties.*') || request()->routeIs('finance.registration.party*') || request()->routeIs('finance.registration.wl-beneficiaries.*') || request()->routeIs('finance.registration.sf-beneficiaries.*') ? 'open' : '' }}>
                        <summary class="nav-link" title="Registration Entry"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg><span>Registration Entry</span><svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></summary>
                        <div class="nav-submenu">
                            <a class="{{ request()->routeIs('finance.registration.parties.*') || request()->routeIs('finance.registration.party*') ? 'active' : '' }}" href="{{ route('finance.registration.parties.index') }}">Party Registration</a>
                            <a class="{{ request()->routeIs('finance.registration.wl-beneficiaries.*') ? 'active' : '' }}" href="{{ route('finance.registration.wl-beneficiaries.index') }}">WL Beneficiary Registration</a>
                            <a class="{{ request()->routeIs('finance.registration.sf-beneficiaries.*') ? 'active' : '' }}" href="{{ route('finance.registration.sf-beneficiaries.index') }}">SF Beneficiary Registration</a>
                        </div>
                    </details>
                @endif

                @if(auth()->user()->isRange())
                    <div class="nav-section-title">Range Finance System</div>

                    <details class="nav-group" open>
                        <summary class="nav-link" title="Voucher Entry">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/></svg>
                            <span>Voucher Entry</span>
                            <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </summary>
                        <div class="nav-submenu">
                            <a class="{{ request()->routeIs('finance.tender-entries.*') ? 'active' : '' }}" href="{{ route('finance.tender-entries.index') }}" title="Tender Entry">Tender Entry</a>
                            <a class="{{ request()->routeIs('finance.free-entries.*') ? 'active' : '' }}" href="{{ route('finance.free-entries.index') }}" title="Free Entry">Free Entry</a>
                            <a class="{{ request()->routeIs('finance.d-wager-salary-entries.*') ? 'active' : '' }}" href="{{ route('finance.d-wager-salary-entries.index') }}" title="D. Wagers Salary">D. Wagers Salary</a>
                            <a class="{{ request()->routeIs('finance.d-wager-arrears-entries.*') ? 'active' : '' }}" href="{{ route('finance.d-wager-arrears-entries.index') }}" title="D. Wagers Arrears">D. Wagers Arrears</a>
                            <a class="{{ request()->routeIs('finance.wl-beneficiary-entries.*') ? 'active' : '' }}" href="{{ route('finance.wl-beneficiary-entries.index') }}" title="WL Beneficiary Entry">WL Beneficiary Entry</a>
                            <a class="{{ request()->routeIs('finance.sf-beneficiary-entries.*') ? 'active' : '' }}" href="{{ route('finance.sf-beneficiary-entries.index') }}" title="SF Beneficiary Entry">SF Beneficiary Entry</a>
                            <a class="{{ request()->routeIs('finance.bt-bill-entries.*') ? 'active' : '' }}" href="{{ route('finance.bt-bill-entries.index') }}" title="B.T. Bill Entry">B.T. Bill Entry</a>
                        </div>
                    </details>

                    <details class="nav-group" {{ request()->routeIs('finance.registration.*') ? 'open' : '' }}>
                        <summary class="nav-link" title="Registration Entry">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                            <span>Registration Entry</span>
                            <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </summary>
                        <div class="nav-submenu">
                            <a class="{{ request()->routeIs('finance.registration.parties.*') || request()->routeIs('finance.registration.party*') ? 'active' : '' }}" href="{{ route('finance.registration.parties.index') }}" title="Party Registration">Party Registration</a>
                            <a class="{{ request()->routeIs('finance.registration.wl-beneficiaries.*') ? 'active' : '' }}" href="{{ route('finance.registration.wl-beneficiaries.index') }}" title="WL Bene. Registration">WL Bene. Registration</a>
                            <a class="{{ request()->routeIs('finance.registration.sf-beneficiaries.*') ? 'active' : '' }}" href="{{ route('finance.registration.sf-beneficiaries.index') }}" title="SF Bene. Registration">SF Bene. Registration</a>
                        </div>
                    </details>

                    <details class="nav-group">
                        <summary class="nav-link" title="Import from Last Year">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                            <span>Import from Last Year</span>
                            <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                        </summary>
                        <div class="nav-submenu">
                            <a href="#" title="Import Parties Reg. By Range">Import Parties Reg. By Range</a>
                            <a href="#" title="Import SF Beneficiaries">Import SF Beneficiaries</a>
                        </div>
                    </details>

                    <a class="nav-link" href="#" title="Update Itemwise">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/><path d="M3 12a9 9 0 0 1 15.74-6.26L21 8"/><path d="M16 8h5V3"/></svg>
                        <span>Update Itemwise</span>
                    </a>
                    <a class="nav-link" href="#" title="Check for duplications">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        <span>Check for duplications</span>
                    </a>
                    <a class="nav-link" href="#" title="Refresh Manually">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2v6h-6"/><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M3 22v-6h6"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/></svg>
                        <span>Refresh Manually</span>
                    </a>
                    <a class="nav-link danger" href="#" title="Delete Entry">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                        <span>Delete Entry</span>
                    </a>
                    <a class="nav-link" href="#" title="Help">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 1 1 5.8 1c0 2-3 2-3 4"/><path d="M12 17h.01"/></svg>
                        <span>Help</span>
                    </a>
                @endif

                <a class="nav-link {{ request()->routeIs('office-profile.*') ? 'active' : '' }}" href="{{ route('office-profile.edit') }}" title="Office Profile &amp; Logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M8 10h.01M16 10h.01"/></svg>
                    <span>Office Profile &amp; Logo</span>
                </a>

                <a class="nav-link {{ request()->routeIs('password.*') ? 'active' : '' }}" href="{{ route('password.edit') }}" title="Password">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <span>Password</span>
                </a>
                @endif
            </nav>

            <div class="mt-auto border-t border-emerald-100 p-3">
                <div class="user-tile mb-3 rounded-lg bg-emerald-50 px-3 py-3">
                    <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs capitalize text-emerald-700">{{ auth()->user()->role }} user</p>
                    @if($switchedBy = \App\Support\RoleSwitch::switchedBy())
                        <p class="mt-1 truncate text-xs text-amber-800">by {{ $switchedBy->name }} (switched)</p>
                    @endif
                </div>
                @if($switchedBy)
                    <form method="POST" action="{{ route('role-switch.stop') }}" class="mb-2">
                        @csrf
                        <button class="nav-link w-full bg-amber-100 text-amber-900" type="submit" title="Return to Division">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-1"/></svg>
                            <span>Return to {{ $switchedBy->name }}</span>
                        </button>
                    </form>
                @elseif(($switchRanges = \App\Support\RoleSwitch::rangesFor(auth()->user()))->isNotEmpty())
                    <form method="POST" action="{{ route('role-switch.start') }}" class="mb-2 space-y-1" onsubmit="return confirm('Switch to the selected range?')">
                        @csrf
                        <select name="range_id" class="form-select min-h-9 w-full py-1 text-sm" required aria-label="Range to switch to">
                            <option value="">Choose a range...</option>
                            @foreach($switchRanges as $sr)<option value="{{ $sr->id }}">{{ $sr->name }}</option>@endforeach
                        </select>
                        <button class="nav-link w-full" type="submit" title="Switch role">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 3h5v5"/><path d="M21 3l-7 7"/><path d="M8 21H3v-5"/><path d="M3 21l7-7"/></svg>
                            <span>Switch role</span>
                        </button>
                    </form>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-link w-full" type="submit" title="Logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <div id="mobileShade" class="mobile-shade"></div>

        <main class="min-w-0">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/85 px-4 backdrop-blur md:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button id="sidebarToggle" class="icon-button" type="button" aria-label="Toggle navigation" title="Toggle navigation">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-semibold text-slate-950">{{ $heading ?? 'Dashboard' }}</h1>
                        <p class="truncate text-xs text-slate-500">{{ $subheading ?? 'Forest stock and administrative access control' }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('financial-year.switch') }}" class="ml-auto mr-3 flex items-center gap-2">
                    @csrf
                    <label class="hidden text-xs font-semibold text-slate-500 sm:block" for="fySwitch">Financial year</label>
                    <select id="fySwitch" name="financial_year_id" class="form-select min-h-9 py-1 text-sm" onchange="this.form.submit()">
                        @foreach(\App\Models\FinancialYear::orderBy('code')->get() as $fyOpt)
                            <option value="{{ $fyOpt->id }}" @selected($fyOpt->id === \App\Support\CurrentFinancialYear::id())>{{ $fyOpt->code }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="hidden items-center gap-2 rounded-lg border border-emerald-100 bg-white px-3 py-2 text-sm text-slate-600 sm:flex">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                    {{ now()->format('d M Y') }}
                </div>
            </header>

            <section class="p-4 md:p-6">
                @if(session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if($switchedBy)
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-400 bg-amber-100 px-4 py-3 text-sm text-amber-950">
                        <span><strong>Switched role:</strong> {{ $switchedBy->name }} is working as <strong>{{ auth()->user()->name }}</strong> range.</span>
                        <form method="POST" action="{{ route('role-switch.stop') }}">@csrf<button class="secondary-button" type="submit">Return to {{ $switchedBy->name }}</button></form>
                    </div>
                @endif
                @if($errors->has('role_switch'))
                    <div class="mb-4 rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">{{ $errors->first('role_switch') }}</div>
                @endif
                @php($subStatus = \App\Support\YearSubscription::status(auth()->user(), \App\Support\CurrentFinancialYear::model()))
                @if($subStatus === 'grace')
                    <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        The subscription of {{ \App\Support\CurrentFinancialYear::model()->code }} is not yet recorded for your office. You can work normally during the grace period until <strong>{{ \App\Support\YearSubscription::graceUntil(\App\Support\CurrentFinancialYear::model())->format('d M Y') }}</strong>; after that the year becomes read-only for your office until the payment is recorded.
                    </div>
                @elseif($subStatus === 'blocked')
                    <div class="mb-4 rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        <strong>Read only:</strong> the subscription of {{ \App\Support\CurrentFinancialYear::model()->code }} is not recorded for your office and the grace period has ended. You can view and print, but not enter or change data. Please contact the administrator.
                    </div>
                @endif

                {{ $slot }}
            </section>
        </main>
    </div>
</body>
</html>
