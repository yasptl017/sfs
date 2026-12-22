<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $data['report_title'] }} - {{ $month }} | Forest Inventory</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        .sum-table { width: 100%; border-collapse: collapse; font-size: 9pt; font-variant-numeric: tabular-nums; }
        .sum-table th, .sum-table td { border: 0.5pt solid #000; padding: 3px 5px; vertical-align: middle; }
        .sum-table thead th { background: #5B95F9; color: #000; font-weight: 700; text-align: center; }
        .sum-table .sum-alt td { background: #E8F0FE; }
        .sum-table .sum-sub td { background: #f8fafc; font-weight: 700; }
        .sum-table .sum-major td { background: #E8F0FE; font-weight: 700; border-top: 1pt solid #000; }
        .sum-table .sum-grand td { background: #AFC9F8; font-weight: 700; border-top: 1.5pt solid #000; }
        .sum-group { break-inside: avoid; page-break-inside: avoid; margin-bottom: 1.5rem; }
        @media print {
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                font-size: 8pt !important;
            }
            .no-print {
                display: none !important;
            }
            .page-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                page-break-inside: auto !important;
            }
            tr {
                page-break-inside: avoid !important;
                page-break-after: auto !important;
            }
            thead {
                display: table-header-group !important;
            }
            th, td {
                padding: 3px 4px !important;
            }
            .sum-table thead th { background: #5B95F9 !important; color: #000 !important; }
            .sum-table .sum-alt td, .sum-table .sum-major td { background: #E8F0FE !important; }
            .sum-table .sum-grand td { background: #AFC9F8 !important; }
            .signatures-block {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                margin-top: 1.5rem !important;
            }
            @page {
                size: A4 landscape;
                margin: 8mm 7mm 10mm 7mm;
            }
        }
    </style>
</head>
<body class="bg-stone-100 text-slate-900 font-sans antialiased p-4 sm:p-6 print:p-0 print:bg-white">
    <div class="max-w-[297mm] mx-auto space-y-4 print:max-w-none print:m-0 print:space-y-0">
        
        <!-- Print Control Bar -->
        <div class="no-print flex items-center justify-between bg-white rounded-lg border border-emerald-200 p-3 shadow-sm">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    {{ $data['report_title'] }}
                </span>
                <span class="text-xs sm:text-sm font-semibold text-slate-800">
                    Month: <strong>{{ $month }}</strong> | Mode: <strong>{{ $paymentMode }}</strong>
                </span>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.pdf-link', ['styled' => true])
                <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="secondary-button text-xs py-1.5 px-3">Excel</a>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="secondary-button text-xs py-1.5 px-3">CSV</a>
                <button onclick="window.print()" class="primary-button text-xs py-1.5 px-4 bg-emerald-700 hover:bg-emerald-800 flex items-center gap-1.5 font-bold shadow-sm">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd" />
                    </svg>
                    <span>Print / Save as PDF</span>
                </button>
                <button onclick="window.close()" class="secondary-button text-xs py-1.5 px-3">
                    Close Window
                </button>
            </div>
        </div>

        <div class="page-sheet bg-white rounded-xl border border-slate-300 p-6 sm:p-8 shadow-sm print:border-none print:shadow-none print:p-0 print:rounded-none">
            <!-- Official Header -->
            <div class="border-b-2 border-slate-900 pb-2.5 mb-4 space-y-1">
                <div class="flex items-center justify-between gap-3">
                    <img src="{{ $data['logo_url'] ?? asset('images/gujarat-forest-logo.svg') }}" alt="Logo" class="h-12 w-12 object-contain shrink-0">
                    <div class="text-center flex-1 space-y-0.5">
                        <h1 class="text-xs sm:text-sm font-black text-slate-950 uppercase tracking-widest">
                            GUJARAT STATE FOREST DEPARTMENT
                        </h1>
                        <h2 class="text-sm sm:text-base font-black text-slate-900 uppercase tracking-wide">
                            {{ $data['division_name'] }}
                        </h2>
                        <h3 class="text-xs sm:text-sm font-bold text-emerald-950 uppercase">
                            {{ $data['report_title'] }}
                        </h3>
                        @if(!empty($data['address']))
                            <p class="text-[10px] text-slate-600 font-medium">{{ $data['address'] }}</p>
                        @endif
                    </div>
                    <div class="w-12 shrink-0 hidden sm:block"></div>
                </div>
                <div class="flex justify-between items-center text-[10px] sm:text-xs text-slate-700 pt-1 border-t border-slate-200 mt-1 font-semibold">
                    <span><strong>Month:</strong> {{ $data['month'] }}-{{ $data['month_year'] }}</span>
                    <span><strong>Payment Mode:</strong> {{ $data['payment_mode'] }}</span>
                    <span><strong>Date:</strong> {{ now()->format('d/m/Y') }}</span>
                </div>
            </div>

            @if($reportType === 'summary_abstract')
                @php
                    $inr = fn ($v) => \App\Support\Format::inr($v, 0);
                    $has2406 = collect($data['sections'])->contains(fn ($s) => str_starts_with($s['demand_key'], '2406'));
                    $has4406 = collect($data['sections'])->contains(fn ($s) => str_starts_with($s['demand_key'], '4406'));
                    $printed2406 = false;
                    $rowIdx = 0;
                @endphp
                <table class="sum-table mb-4">
                    <thead>
                        <tr>
                            <th style="text-align: left; width: 28%">Scheme</th>
                            <th>Sanctioned<br>Grant</th>
                            <th>Released<br>Grant</th>
                            <th>Expenditure<br>upto last<br>month</th>
                            <th>Expenditure<br>of current<br>month</th>
                            <th>Total<br>Expenditure</th>
                            <th>Remaining<br>Requirement</th>
                            <th>Total<br>Requirement</th>
                            <th>% of<br>Sanctioned<br>Grant</th>
                            <th>% of<br>Released<br>Grant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['sections'] as $sec)
                            @if(!$printed2406 && $has2406 && !str_starts_with($sec['demand_key'], '2406'))
                                @php $printed2406 = true; @endphp
                                <tr class="sum-major">
                                    <td style="text-align: right">2406 Total:</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['sanctioned']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['released']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['last_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['current_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['total_exp']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['rem_req']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['total_req']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $data['head_2406_totals']['pct_sanctioned'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $data['head_2406_totals']['pct_released'] }}</td>
                                </tr>
                            @endif
                            @foreach($sec['schemes'] as $sch)
                                @php $rowIdx++; @endphp
                                <tr class="{{ $rowIdx % 2 === 0 ? 'sum-alt' : '' }}">
                                    <td>{{ $sch['name'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['sanctioned']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['released']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['last_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['current_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['total_exp']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['rem_req']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($sch['total_req']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $sch['pct_sanctioned'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $sch['pct_released'] }}</td>
                                </tr>
                            @endforeach
                            <tr class="sum-sub">
                                <td style="text-align: right">{{ $sec['demand_key'] }} Total:</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['sanctioned']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['released']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['last_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['current_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['total_exp']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['rem_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($sec['subtotal']['total_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $sec['subtotal']['pct_sanctioned'] }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $sec['subtotal']['pct_released'] }}</td>
                            </tr>
                        @endforeach
                        @if(!$printed2406 && $has2406)
                            <tr class="sum-major">
                                <td style="text-align: right">2406 Total:</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['sanctioned']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['released']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['last_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['current_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['total_exp']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['rem_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_2406_totals']['total_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $data['head_2406_totals']['pct_sanctioned'] }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $data['head_2406_totals']['pct_released'] }}</td>
                            </tr>
                        @endif
                        @if($has4406)
                            <tr class="sum-major">
                                <td style="text-align: right">4406 Total:</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['sanctioned']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['released']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['last_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['current_month']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['total_exp']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['rem_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $inr($data['head_4406_totals']['total_req']) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $data['head_4406_totals']['pct_sanctioned'] }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ $data['head_4406_totals']['pct_released'] }}</td>
                            </tr>
                        @endif
                        <tr class="sum-grand">
                            <td style="text-align: right">Grand Total:</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['sanctioned']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['released']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['last_month']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['current_month']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['total_exp']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['rem_req']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $inr($data['grand_totals']['total_req']) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $data['grand_totals']['pct_sanctioned'] }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ $data['grand_totals']['pct_released'] }}</td>
                        </tr>
                    </tbody>
                </table>

            @else
                @php
                    $inr = fn ($v) => \App\Support\Format::inr($v, 0);
                    $isMerged = $reportType === 'summary_merged_salary';
                @endphp
                @foreach($data['groups'] as $g)
                    <div class="sum-group">
                        <div style="font-weight: 700; font-size: 10pt; margin: 0 0 4px; text-align: center;">
                            Operating Head: {{ $g['operating_head'] }}
                        </div>
                        <table class="sum-table">
                            <thead>
                                <tr>
                                    <th style="width: 3.5%">Sr.<br>No.</th>
                                    <th style="text-align: left">Item</th>
                                    <th style="white-space: nowrap">Object Class</th>
                                    <th style="text-align: left">Model</th>
                                    <th>Allotment</th>
                                    @if($isMerged)<th>LC_Issued</th>@endif
                                    <th>P_Exp</th>
                                    <th>C_Exp</th>
                                    <th>Total_Exp</th>
                                    @if($isMerged)<th>Pending<br>vouchers</th>@endif
                                    <th>Total<br>Requirement</th>
                                    <th>Change In<br>Requirement</th>
                                    <th>Remaining<br>Requirement</th>
                                    @if($isMerged)<th>Remarks</th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($g['items'] as $it)
                                    <tr class="{{ $loop->even ? 'sum-alt' : '' }}">
                                        <td style="text-align: center">{{ $it['sr_no'] }}</td>
                                        <td>{{ $it['item'] }}</td>
                                        <td style="white-space: nowrap">{{ $it['obj_class'] }}</td>
                                        <td>{{ $it['model'] }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['allotment']) }}</td>
                                        @if($isMerged && $it['lc_rowspan'] > 0)
                                            <td rowspan="{{ $it['lc_rowspan'] }}" style="text-align: right; white-space: nowrap; background: #fff">{{ $inr($it['lc_issued']) }}</td>
                                        @endif
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['p_exp']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['c_exp']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['total_exp']) }}</td>
                                        @if($isMerged)<td style="text-align: right; white-space: nowrap">{{ $inr($it['pending']) }}</td>@endif
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['tot_req']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['req_change']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $inr($it['rem_req']) }}</td>
                                        @if($isMerged)<td>{{ $it['remarks'] ?? '' }}</td>@endif
                                    </tr>
                                @endforeach
                                <tr class="sum-grand">
                                    <td colspan="4" style="text-align: right">Total:</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['allotment']) }}</td>
                                    @if($isMerged)<td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['lc_issued']) }}</td>@endif
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['p_exp']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['c_exp']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['total_exp']) }}</td>
                                    @if($isMerged)<td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['pending']) }}</td>@endif
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['tot_req']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['req_change']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $inr($g['totals']['rem_req']) }}</td>
                                    @if($isMerged)<td></td>@endif
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endforeach
            @endif

            <!-- Signatures Section -->
            <div class="signatures-block flex justify-between items-end pt-6 text-xs font-bold text-slate-900">
                <div class="text-center px-4">
                    <div class="border-t-2 border-slate-800 pt-1 w-56">
                        <div>મુખ્ય હિસાબનીશ</div>
                        <div class="text-[11px] font-medium text-slate-600">Chief Accountant</div>
                    </div>
                </div>
                <div class="text-center px-4">
                    <div class="border-t-2 border-slate-800 pt-1 w-64">
                        @if(!empty($data['officer_name']))
                            <div class="font-bold text-slate-950">{{ $data['officer_name'] }}</div>
                        @endif
                        <div>{{ $data['officer_designation_gujarati'] ?? 'નાયબ વન સંરક્ષક' }}</div>
                        <div class="text-[11px] font-medium text-slate-600">{{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}</div>
                        <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>
</html>
