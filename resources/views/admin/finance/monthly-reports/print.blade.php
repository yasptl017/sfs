<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $data['report_title'] }} - {{ $month }} ({{ $paymentMode }}) | Forest Inventory</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
    <style>
        .d36-section {
            box-sizing: border-box;
            width: 100%;
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto 1rem;
            padding: 17mm 14mm 12mm 25mm;
            background: #fff;
            color: #000;
            font: 10pt/1.2 Arial, sans-serif;
            box-shadow: 0 1px 5px rgba(15, 23, 42, .16);
        }
        .d36-header { margin-bottom: 20pt; }
        .d36-page-code { margin-bottom: 2pt; font: bold 18pt/1.1 Verdana, sans-serif; text-align: right; }
        .d36-title, .d36-subtitle, .d36-office { font: bold 12pt/1.25 Calibri, Arial, sans-serif; text-align: center; }
        .d36-title { margin-bottom: 5pt; }
        .d36-subtitle { margin-bottom: 5pt; }
        .d36-classification { margin: 23pt 0 11.5pt; padding-left: 4.5pt; font: bold 11pt/1.78 "Times New Roman", serif; }
        /* Let long rupee amounts borrow space from the wrapping description columns. */
        .d36-table { width: 100%; table-layout: auto; font: 10pt/1.15 Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .d36-table th, .d36-table td { border: .5pt solid #000; padding: 3px 4px; vertical-align: middle; }
        .d36-table thead th { background: #5B95F9; color: #000; padding: 14px 4px; font: bold 10pt/1.2 Calibri, Arial, sans-serif; text-align: center; }
        .d36-table thead th:first-child { padding-left: 1px; padding-right: 1px; }
        .d36-table .d36-minor-head { background: #fff; font-weight: bold; }
        .d36-table .d36-entry-shaded { background: #E8F0FE; }
        .d36-table .d36-subtotal { background: #fff; font-weight: bold; }
        .d36-table .d36-minor-total { background: #E8F0FE; font-weight: bold; }
        .d36-table .d36-grand { background: #AFC9F8; font-weight: bold; }
        .d36-code { display: block; margin-top: 1pt; font-size: 10pt; font-weight: bold; }
        .d36-signatures { position: relative; height: 105pt; margin-top: 20pt; }
        .d36-date { position: absolute; left: 0; top: 0; }
        .d36-officer { position: absolute; right: 20pt; bottom: 0; width: 180pt; text-align: center; }
        .d36-empty { margin-top: 20pt; font: 11pt/1.4 Arial, sans-serif; }
        .f63 table { width: 100%; border-collapse: collapse; font: 8.5pt/1.25 Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .f63 table th, .f63 table td { border: 0.5pt solid #000; padding: 3px 4px; vertical-align: middle; }
        .f63 table thead th { background: #5B95F9 !important; color: #000 !important; text-align: center !important; font-weight: 700; }
        .f63 table tbody tr:nth-child(even) td { background: #E8F0FE; }
        .f63 table tbody tr.f63-total td { background: #AFC9F8 !important; font-weight: 700; border-top: 1pt solid #000; }
        .challan-table { width: 100%; border-collapse: collapse; font: 8.5pt/1.25 'Noto Sans Gujarati', 'Shruti', Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .challan-table th, .challan-table td { border: 0.5pt solid #000; padding: 3px 4px; vertical-align: middle; overflow-wrap: break-word; }
        .challan-table thead th { background: #5B95F9; color: #000; font-weight: 700; text-align: center; }
        .challan-table tbody tr:nth-child(even) td { background: #E8F0FE; }
        .challan-table tr.challan-total td { background: #AFC9F8 !important; font-weight: 700; border-top: 1pt solid #000; }
        .payslip-page { box-sizing: border-box; max-width: 210mm; margin: 0 auto 1.25rem; padding: 14mm 16mm; background: #fff; color: #000; font: 10.5pt/1.4 Arial, sans-serif; box-shadow: 0 1px 5px rgba(15, 23, 42, .16); }
        .payslip-table { width: 100%; border-collapse: collapse; font: 10pt/1.35 Arial, sans-serif; font-variant-numeric: tabular-nums; }
        .payslip-table th, .payslip-table td { border: 0.8pt solid #000; padding: 5px 8px; vertical-align: middle; }
        .payslip-table thead th { background: #d9d9d9; font-weight: 700; text-align: center; }
        .payslip-net { width: 100%; border-collapse: collapse; margin-top: 14px; font: bold 10pt/1.4 Arial, sans-serif; }
        .payslip-net td { border: 0.8pt solid #000; padding: 6px 8px; background: #f3f4f6; }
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
            .monthly-sheet, .d36-section {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .d36-page-break {
                page-break-after: always !important;
                break-after: page !important;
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
            tfoot {
                display: table-footer-group !important;
            }
            th, td {
                padding: 3px 5px !important;
            }
            .d36-table th, .d36-table td {
                padding: 3px 4px !important;
            }
            .d36-table thead th {
                background: #5B95F9 !important;
                color: #000 !important;
                padding: 14px 4px !important;
                font: bold 10pt/1.2 Calibri, Arial, sans-serif !important;
                text-align: center !important;
            }
            .d36-table thead th:first-child {
                padding-left: 1px !important;
                padding-right: 1px !important;
            }
            .signatures-block {
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                margin-top: 1.25rem !important;
            }
            .d36-section { min-height: 0 !important; }
            .d36-table { width: calc(100% - 2px) !important; } /* Keep the outer border inside the printable area. */
            .d36-table .d36-subhead-group { break-inside: avoid !important; page-break-inside: avoid !important; }
            .d36-signatures { break-inside: avoid !important; page-break-inside: avoid !important; }
            .f63 table tbody td:nth-child(2) { white-space: nowrap; font-size: 8pt !important; }
            .f63 table th, .f63 table td { font-size: 8.5pt !important; padding: 3px 2px !important; font-family: Arial, sans-serif !important; }
            .f63 table tbody tr:nth-child(even) td { background: #E8F0FE !important; }
            .f63 table tbody tr.f63-total td { background: #AFC9F8 !important; }
            .f63 .f63-words, .f63 .signatures-block, .f63 .signatures-block * { font-size: 10.5pt !important; }
            .challan-table thead th { background: #5B95F9 !important; color: #000 !important; }
            .challan-table tbody tr:nth-child(even) td { background: #E8F0FE !important; }
            .challan-table tr.challan-total td { background: #AFC9F8 !important; }
            @page {
                @if($reportType === 'form_53_abstract')
                size: A4 portrait;
                margin: 17mm 14mm 12mm 25mm;
                @elseif($reportType === 'epayment_report')
                size: A4 portrait;
                margin: 10mm 8mm 12mm 8mm;
                @elseif($reportType === 'challan_report')
                size: A4 portrait;
                margin: 10mm 8mm 12mm 8mm;
                @elseif($reportType === 'pay_slips')
                size: A4 portrait;
                margin: 12mm 14mm 12mm 14mm;
                @else
                size: A4 landscape;
                margin: 8mm 8mm 12mm 8mm;
                @endif
                @bottom-right { content: "Page " counter(page) " of " counter(pages); font-size: 8pt; color: #334155; }
            }
        }
    </style>
</head>
<body class="bg-stone-100 text-slate-900 font-sans antialiased p-4 sm:p-6 print:p-0 print:bg-white">
    <div class="max-w-[210mm] mx-auto space-y-4 print:max-w-none print:m-0 print:space-y-0">
        
        <!-- Floating Print Control Bar (Hidden on Print) -->
        <div class="no-print flex items-center justify-between bg-white rounded-lg border border-emerald-200 p-3 shadow-sm">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    {{ $data['report_title'] }}
                </span>
                <span class="text-xs sm:text-sm font-semibold text-slate-800">
                    Month: <strong>{{ $month }}</strong> | Mode: <strong>{{ $paymentMode }}</strong>
                    @if($paymentMode === 'IFMS')
                        | Bill types: <strong>{{ $selectedItems ? implode(' + ', $selectedItems) : 'All (Simple Receipt + Contingency)' }}</strong>
                    @endif
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="secondary-button text-xs py-1 px-2" href="{{ route('reports.centre') }}">All Reports</a>
                <a class="secondary-button text-xs py-1 px-2" href="{{ route('division.monthly-reports.index') }}">Monthly Reports</a>
                @php $isDed = in_array($reportType, ['deduction_reports', 'deduction_reports_yearly'], true); @endphp
                @foreach(($isDed ? ['' => 'Bills', 'tds' => 'TDS', 'labour_cess' => 'Labour cess', 'ptax' => 'P.Tax'] : ($reportType === 'gpf_nps_reports' ? ['' => 'GPF', 'nps' => 'NPS'] : ['' => ''])) as $part => $partLabel)
                    <span class="text-[11px] font-semibold text-slate-600">{{ $partLabel }}</span>
                    <a class="secondary-button text-xs py-1 px-2" href="{{ route('division.monthly-reports.export', array_merge(request()->query(), ['export' => 'xlsx', 'part' => $part])) }}">Excel</a>
                    <a class="secondary-button text-xs py-1 px-2" href="{{ route('division.monthly-reports.export', array_merge(request()->query(), ['export' => 'csv', 'part' => $part])) }}">CSV</a>
                @endforeach
                @include('partials.pdf-link', ['styled' => true])
                <button title="For a PDF without browser-added date and title headers, use the PDF button." onclick="window.print()" class="primary-button text-xs py-1.5 px-4 bg-emerald-700 hover:bg-emerald-800 flex items-center gap-1.5 font-bold shadow-sm">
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

        @if($reportType === 'form_53_abstract')
            @if(!empty($data['d36_sections']['demands']))
                @php
                    $d36Dec = 0;
                    array_walk_recursive($data['d36_sections']['demands'], function ($v, $k) use (&$d36Dec) {
                        if (in_array($k, ['last_month', 'during_month', 'progressive', 'total_last_month', 'total_during_month', 'total_progressive'], true) && is_numeric($v) && abs($v - round($v)) > 0.0049) {
                            $d36Dec = 2;
                        }
                    });
                    $amt = fn ($v) => \App\Support\Format::inr($v, $d36Dec);
                @endphp
                @foreach($data['d36_sections']['demands'] as $demand)
                    <div class="d36-section {{ !$loop->last ? 'd36-page-break' : '' }}">
                        <header class="d36-header">
                            <div class="d36-page-code">D-36</div>
                            <div class="d36-title">ABSTRACT: {{ $demand['demand_title'] }}</div>
                            <div class="d36-subtitle">Statement showing the abstract of expenditure figures for the month {{ $month }}-{{ $data['month_year'] }}</div>
                            <div class="d36-office">Office of {{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}, {{ $data['division_name'] }}</div>
                            @if(!empty($data['address']))
                                <div class="text-center">{{ $data['address'] }}</div>
                            @endif
                        </header>

                        <div class="d36-classification">
                            <div><strong>Demand No.:</strong> {{ $demand['demand_no'] }}</div>
                            <div><strong>Sector:</strong> {{ $demand['sector'] }}</div>
                            <div><strong>Sub Sector:</strong> {{ $demand['sub_sector'] }}</div>
                            <div><strong>Major Head:</strong> {{ $demand['major_head'] }}</div>
                            <div><strong>Sub Major Head:</strong> {{ $demand['sub_major_head'] }}</div>
                            <div class="font-normal">
                                Payment Mode: {{ $paymentMode }}
                                @if($paymentMode === 'IFMS')
                                    | Bill types: {{ $selectedItems ? implode(' + ', $selectedItems) : 'All (Simple Receipt + Contingency)' }}
                                @endif
                            </div>
                        </div>

                        <table class="d36-table">
                            <colgroup>
                                <col style="width: 4.2%">
                                <col style="width: 29%">
                                <col style="width: 29%">
                                <col style="width: 12.6%">
                                <col style="width: 12.6%">
                                <col style="width: 12.6%">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>Sr.<br>No.</th>
                                    <th>Sub Head</th>
                                    <th>Object Head</th>
                                    <th>Up to the<br>Last Month</th>
                                    <th>During the<br>Month</th>
                                    <th>Progressive<br>Total</th>
                                </tr>
                            </thead>
                            @foreach($demand['minor_heads'] as $minor)
                                @foreach($minor['sub_heads'] as $sub)
                                    @php
                                        $subShade = $sub['sr_no'] % 2 === 0 ? 'd36-entry-shaded' : '';
                                    @endphp
                                    <tbody class="d36-subhead-group">
                                        @if($loop->first)
                                            <tr><td colspan="6" class="d36-minor-head">{{ $minor['name'] }}</td></tr>
                                        @endif
                                        @foreach($sub['objects'] as $oIdx => $obj)
                                            <tr>
                                                @if($oIdx === 0)
                                                    <td rowspan="{{ count($sub['objects']) }}" class="{{ $subShade }}" style="text-align: center">{{ $sub['sr_no'] }}</td>
                                                    <td rowspan="{{ count($sub['objects']) }}" class="{{ $subShade }}">{{ $sub['name'] }}</td>
                                                @endif
                                                <td class="{{ $subShade }}">{{ $obj['name'] }}</td>
                                                <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($obj['last_month']) }}</td>
                                                <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($obj['during_month']) }}</td>
                                                <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($obj['progressive']) }}</td>
                                            </tr>
                                        @endforeach

                                        <tr class="d36-subtotal">
                                            <td colspan="3" class="{{ $subShade }}">
                                                <strong>Total of Sub-Head: {{ $sub['name'] }}</strong>
                                                <span class="d36-code">{{ $sub['code'] }}</span>
                                            </td>
                                            <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($sub['total_last_month']) }}</td>
                                            <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($sub['total_during_month']) }}</td>
                                            <td class="{{ $subShade }}" style="text-align: right; white-space: nowrap">{{ $amt($sub['total_progressive']) }}</td>
                                        </tr>
                                    </tbody>
                                @endforeach
                                <tbody>
                                    <tr class="d36-minor-total">
                                        <td colspan="3">
                                            <span>Total of {{ $minor['name'] }}</span>
                                            <span class="d36-code">{{ $minor['code'] }}</span>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap">{{ $amt($minor['total_last_month']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $amt($minor['total_during_month']) }}</td>
                                        <td style="text-align: right; white-space: nowrap">{{ $amt($minor['total_progressive']) }}</td>
                                    </tr>
                                </tbody>
                            @endforeach
                            <tbody>
                                <tr class="d36-grand">
                                    <td colspan="3" style="text-align: right">Total of {{ $demand['demand_title'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $amt($demand['total_last_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $amt($demand['total_during_month']) }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ $amt($demand['total_progressive']) }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="d36-signatures">
                            <div class="d36-date"><strong>Date:</strong></div>
                            <div class="d36-officer">
                                <div>{{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}</div>
                                <div>{{ $data['division_name'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="d36-empty rounded-lg border border-slate-300 bg-white p-6 text-center">
                    <h2 class="font-bold">Form-53 Abstract (D-36) - {{ $month }}-{{ $data['month_year'] }}</h2>
                    @if(!empty($data['totals']['count']))
                        <p class="mt-2">Approved bills exist for this period, but no D-36 rows were found. Check the budget codes and operating heads with Division.</p>
                    @else
                        <p class="mt-2">No expenditure data is available for this month in the current financial year.</p>
                    @endif
                </div>
            @endif

        @elseif($reportType === 'epayment_report')
            <!-- ========================================== -->
            <!-- FORMAT: E-PAYMENT FORM NO. 63 SCHEDULE     -->
            <!-- ========================================== -->
            @php $f63End = \Illuminate\Support\Carbon::parse('1 '.$data['month'].' '.$data['month_year']); $f63Total = array_sum(array_column($data['epayment_items'], 'bill_epayment')); @endphp
            <div class="monthly-sheet f63 bg-white rounded-xl border border-slate-300 p-6 sm:p-8 shadow-sm print:border-none print:shadow-none print:p-0 print:rounded-none">
                <div class="mb-4 text-center text-slate-950" style="line-height:1.35">
                    <h1 style="font-size:18pt; font-weight:800">{{ $data['division_name'] }} (D-36)</h1>
                    <h2 style="font-size:13.5pt; font-weight:700">Form: 63 : Schedule of E-Payment during the Month of {{ $f63End->format('F') }}-{{ $data['month_year'] }}</h2>
                    <h3 style="font-size:11pt; font-weight:700">Head: 8782 00 103 12 Forest Cheques Issued (New- E-Payment)</h3>
                </div>

                <table class="mb-4">
                    <thead>
                        <tr>
                            <th style="width: 4.5%">Sr.<br>No.</th>
                            <th style="width: 20%">Head</th>
                            <th style="width: 7%">Bill No.</th>
                            <th style="width: 8%">Treasury<br>Voucher No.</th>
                            <th style="width: 11%">Treasury<br>Approval<br>Date</th>
                            <th style="width: 13.5%">ePayment Code</th>
                            <th style="width: 12%">Payable Total<br>Amount</th>
                            <th style="width: 12%">Net Amount</th>
                            <th style="width: 12%">Bill ePayment<br>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['epayment_items'] as $ep)
                            <tr>
                                <td style="text-align: center">{{ $ep['sr_no'] }}</td>
                                <td style="white-space: nowrap">{{ $ep['head'] }}</td>
                                <td style="text-align: center">{{ $ep['bill_no'] }}</td>
                                <td style="text-align: center">{{ $ep['treasury_vr_no'] }}</td>
                                <td style="text-align: center; white-space: nowrap">{{ $ep['approval_date'] }}</td>
                                <td style="text-align: center">{{ $ep['epayment_code'] }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($ep['payable_total'], 0) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($ep['net_amount'], 0) }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($ep['bill_epayment'] ?? $ep['net_amount'], 0) }}</td>
                            </tr>
                        @endforeach
                        <tr class="f63-total">
                            <td colspan="6" style="text-align: right">Total:</td>
                            <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr(array_sum(array_column($data['epayment_items'], 'payable_total')), 0) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr(array_sum(array_column($data['epayment_items'], 'net_amount')), 0) }}</td>
                            <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr(array_sum(array_column($data['epayment_items'], 'bill_epayment')), 0) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="f63-words text-xs font-bold text-slate-950">
                    Rs. {{ \App\Support\Format::inr($f63Total, 0) }}/- Rupees {{ \App\Support\AmountInWords::number((int) round($f63Total)) }} Only.<br>Date- {{ $f63End->endOfMonth()->format('d/m/Y') }}
                </div>

                <div class="signatures-block flex justify-end items-end pt-8 text-xs font-bold text-slate-900">
                    <div class="text-center px-4">
                        <div class="border-t-2 border-slate-800 pt-1 w-56">
                            <div>Dy. Conservator of Forests</div>
                            <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($reportType === 'challan_report')
            <!-- ========================================== -->
            <!-- FORMAT: 0406 TREASURY REMITTANCE CHALLAN   -->
            <!-- ========================================== -->
            @php
                $challanTotal = (float) array_sum(array_column($data['challan_items'], 'amount'));
                $challanWords = 'Rupees '.\App\Support\AmountInWords::number((int) round($challanTotal)).' Only';
            @endphp
            <div class="monthly-sheet bg-white rounded-xl border border-slate-300 p-6 sm:p-8 shadow-sm print:border-none print:shadow-none print:p-0 print:rounded-none">
                <div class="pb-2 mb-3 text-center space-y-0.5">
                    <h1 class="text-sm font-black text-slate-950 uppercase">{{ $data['division_name'] }} (D-36)</h1>
                    <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">Schedule of 0406 01 800 05 Remittance Remitted into Treasury</h2>
                    <h3 class="text-[11px] font-bold text-slate-800">For the Month of - {{ $data['month'] }}-{{ $data['month_year'] }}</h3>
                </div>

                <table class="challan-table mb-3">
                    <thead>
                        <tr>
                            <th style="width: 4.5%">Sr.<br>No.</th>
                            <th style="width: 11%">Date of<br>Remittance</th>
                            <th style="width: 8.5%">Challan<br>No.</th>
                            <th style="width: 14%">Name of<br>Treasury /<br>Bank</th>
                            <th style="width: 13%">By Whom<br>Remitted</th>
                            <th>Details of Recovery</th>
                            <th style="width: 10%">Amount</th>
                            <th style="width: 11%">Vr. No. &amp;<br>Month</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['challan_items'] as $ch)
                            <tr>
                                <td style="text-align: center">{{ $ch['sr_no'] }}</td>
                                <td style="text-align: center; white-space: nowrap">{{ $ch['date'] }}</td>
                                <td style="text-align: center">{{ $ch['challan_no'] }}</td>
                                <td>{{ $ch['treasury'] }}</td>
                                <td>{{ $ch['remitted_by'] ?? '' }}</td>
                                <td>{{ $ch['recovery_details'] }}</td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($ch['amount'], 0) }}</td>
                                <td style="text-align: center; white-space: nowrap">{{ $ch['vr_month'] ?? '' }}</td>
                            </tr>
                        @endforeach
                        <tr class="challan-total">
                            <td colspan="6" style="text-align: right">TOTAL:</td>
                            <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($challanTotal, 0) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>

                <p style="font: bold 8.5pt/1.4 Arial, sans-serif; margin: 4px 0 0;">
                    Rs. {{ \App\Support\Format::inr($challanTotal, 0) }}/- In Words: {{ $challanWords }}
                </p>

                <div class="signatures-block flex justify-between items-end pt-4 text-xs font-bold text-slate-900">
                    <div class="text-[11px] text-slate-900"><strong>Date:</strong> {{ $data['month_end_date'] ?? now()->format('d/m/Y') }}</div>
                    <div class="text-center px-4">
                        <div>{{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}</div>
                        <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                    </div>
                </div>
            </div>

        @elseif($reportType === 'gpf_nps_reports')
            <!-- ========================================== -->
            <!-- FORMAT: GPF & NPS MONTHLY STATEMENTS       -->
            <!-- ========================================== -->
            @php
                $pfPart = request()->query('part');
                $pfSections = [];
                if ($pfPart !== 'nps') {
                    $pfSections[] = ['label' => 'GPF', 'items' => $data['gpf_items'] ?? []];
                }
                if ($pfPart !== 'gpf') {
                    $pfSections[] = ['label' => 'NPS', 'items' => $data['nps_items'] ?? []];
                }
                $pfMonthLabel = strtoupper($data['month']).':'.$data['month_year'];
            @endphp
            @foreach($pfSections as $sec)
                @php
                    $pfLabel = $sec['label'];
                    $pfItems = $sec['items'];
                    $pfTotal = (float) array_sum(array_column($pfItems, 'amount'));
                    $pfGross = (float) array_sum(array_column($pfItems, 'gross_amount'));
                @endphp
                <div class="monthly-sheet bg-white rounded-xl border border-slate-300 p-6 sm:p-8 shadow-sm print:border-none print:shadow-none print:p-0 print:rounded-none {{ !$loop->last ? 'd36-page-break mb-6' : '' }}">
                    <div class="pb-2 mb-3 text-center space-y-0.5">
                        <h1 class="text-base font-black text-slate-950">{{ $data['division_name'] }}</h1>
                        <h2 class="text-sm font-extrabold text-slate-900">{{ $pfLabel }} Report</h2>
                        <h3 class="text-xs font-bold text-slate-800">Statement Showing the details of {{ $pfLabel }} for the month of {{ $pfMonthLabel }}</h3>
                    </div>

                    <table class="challan-table mb-3">
                        <thead>
                            <tr>
                                <th style="width: 4.5%">Sr.<br>No.</th>
                                <th style="width: 24%">Name of Daily Wager</th>
                                <th style="width: 11%">Amount of<br>{{ $pfLabel }} Deducted</th>
                                <th style="width: 11%">Month/year of<br>{{ $pfLabel }} Deduction</th>
                                <th style="width: 10%">Salary<br>month/year</th>
                                <th style="width: 9%">Voucher<br>No.</th>
                                <th style="width: 10.5%">Total Amount</th>
                                <th>Scheme</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pfItems as $row)
                                <tr>
                                    <td style="text-align: center">{{ $row['sr_no'] }}</td>
                                    <td>{{ $row['name'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($row['amount'], 0) }}</td>
                                    <td style="text-align: center; white-space: nowrap">{{ $row['deduction_month'] ?? ($data['month'].'-'.$data['month_year']) }}</td>
                                    <td style="text-align: center; white-space: nowrap">{{ $row['period'] }}</td>
                                    <td style="text-align: center; white-space: nowrap">{{ $row['voucher_no'] }}</td>
                                    <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($row['gross_amount'] ?? 0, 0) }}</td>
                                    <td>{{ $row['scheme'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" style="text-align: center">No {{ $pfLabel }} deductions for this period.</td></tr>
                            @endforelse
                            <tr class="challan-total">
                                <td colspan="2" style="text-align: left">Total:</td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($pfTotal, 0) }}</td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td style="text-align: right; white-space: nowrap">{{ \App\Support\Format::inr($pfGross, 0) }}</td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>

                    <p style="font: bold 8.5pt/1.4 Arial, sans-serif; margin: 4px 0 0;">
                        Rs.{{ \App\Support\Format::inr($pfTotal, 0) }}/- In Words: Rupees {{ \App\Support\AmountInWords::number((int) round($pfTotal)) }} Only<br>
                        Dt. {{ $data['month_end_date'] ?? now()->format('d/m/Y') }}
                    </p>

                    <div class="signatures-block flex justify-end pt-6 text-xs font-bold text-slate-900">
                        <div class="text-center px-4">
                            <div>{{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}</div>
                            <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach

        @elseif($reportType === 'pay_slips')
            <!-- ========================================== -->
            <!-- FORMAT: MONTHLY PAY SLIPS (1 PER PAGE A4)  -->
            <!-- ========================================== -->
            @forelse($data['pay_slips_list'] as $slip)
                <div class="payslip-page {{ !$loop->last ? 'd36-page-break' : '' }}">
                    <div style="text-align: center; padding-bottom: 8px; border-bottom: 1.5pt solid #000; margin-bottom: 6px;">
                        <img src="{{ $data['logo_url'] ?? asset('images/gujarat-forest-logo.svg') }}" alt="Logo" style="height: 52px; width: 52px; object-fit: contain; margin: 0 auto 6px;">
                        <h1 style="font-size: 16pt; font-weight: 800; margin: 0;">{{ $data['division_name'] }}</h1>
                        <p style="font-size: 11pt; font-weight: 700; margin: 2px 0 0;">Office of the {{ $data['officer_designation'] ?? 'Deputy Conservator of Forests' }}, {{ $data['division_name'] }}</p>
                    </div>
                    <div style="text-align: right; font-size: 10pt; margin-bottom: 18px;">Date:</div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; font-size: 10.5pt; margin-bottom: 20px;">
                        <div><strong>Name: {{ $slip['employee_name'] }}</strong></div>
                        <div><strong>Salary Month: {{ $slip['month'] }}</strong></div>
                        <div>Designation: {{ $slip['designation'] ?? 'Permanent Daily Wager' }}</div>
                        <div>Pan Card No.: {{ $slip['pan_card_no'] ?? '-' }}</div>
                        <div>Range: {{ $slip['range'] }}</div>
                        <div>Bank: {{ $slip['bank_name'] ?? '-' }}</div>
                        <div>NPS / GPF No.: {{ $slip['nps_no'] ?? '-' }}</div>
                        <div>A/C No.: {{ $slip['account_no'] ?? '-' }}</div>
                    </div>

                    <table class="payslip-table">
                        <thead>
                            <tr>
                                <th colspan="2" style="width: 50%; font-size: 11.5pt;">Salary</th>
                                <th colspan="2" style="width: 50%; font-size: 11.5pt;">Deductions</th>
                            </tr>
                            <tr>
                                <th style="width: 34%">Description</th>
                                <th style="width: 16%">Amount</th>
                                <th style="width: 34%">Description</th>
                                <th style="width: 16%">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($slip['basic_pay'] !== null)
                                <tr><td>Basic Pay</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['basic_pay'], 0) }}</td><td>T.D.S.</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['tds'] ?? 0, 0) }}</td></tr>
                                <tr><td>Grade Pay</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['grade_pay'] ?? 0, 0) }}</td><td>P. Tax</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['pt'] ?? 0, 0) }}</td></tr>
                                <tr><td>D.A.</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['da'] ?? 0, 0) }}</td><td>Group Insurance</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['group_insurance'] ?? 0, 0) }}</td></tr>
                                <tr><td>Medical</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['medical'] ?? 0, 0) }}</td><td>GPF / NPS</td><td style="text-align: right">{{ \App\Support\Format::inr(($slip['gpf'] ?? 0) + ($slip['nps'] ?? 0), 0) }}</td></tr>
                                <tr><td>H.R.A.</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['hra'] ?? 0, 0) }}</td><td>&nbsp;</td><td></td></tr>
                                <tr><td>C.L.A.</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['cla'] ?? 0, 0) }}</td><td>&nbsp;</td><td></td></tr>
                            @else
                                <tr><td>Gross Wage</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['gross_wage'], 0) }}</td><td>T.D.S.</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['tds'] ?? 0, 0) }}</td></tr>
                                <tr><td>&nbsp;</td><td></td><td>P. Tax</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['pt'] ?? 0, 0) }}</td></tr>
                                <tr><td>&nbsp;</td><td></td><td>Group Insurance</td><td style="text-align: right">{{ \App\Support\Format::inr($slip['group_insurance'] ?? 0, 0) }}</td></tr>
                                <tr><td>&nbsp;</td><td></td><td>GPF / NPS</td><td style="text-align: right">{{ \App\Support\Format::inr(($slip['gpf'] ?? 0) + ($slip['nps'] ?? 0), 0) }}</td></tr>
                            @endif
                            <tr style="font-weight: 700;">
                                <td>Total Salary:-</td>
                                <td style="text-align: right">{{ \App\Support\Format::inr($slip['gross_wage'], 0) }}</td>
                                <td>Total Deduction:-</td>
                                <td style="text-align: right">{{ \App\Support\Format::inr($slip['total_deductions'], 0) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="payslip-net">
                        <tr><td>Net Amount: {{ \App\Support\Format::inr($slip['net_payable'], 0) }}</td></tr>
                        <tr><td>Rupees {{ \App\Support\AmountInWords::number((int) round($slip['net_payable'])) }} Only</td></tr>
                    </table>

                    <div style="margin-top: 38mm; text-align: right; font-weight: 700; font-size: 10.5pt; line-height: 1.45;">
                        <div>{{ $data['officer_designation'] ?? 'Dy. Conservator of Forests' }}</div>
                        <div>{{ $data['division_name'] }}</div>
                    </div>
                </div>
            @empty
                <div class="d36-empty rounded-lg border border-slate-300 bg-white p-6 text-center">
                    <h2 class="font-bold">Pay Slips - {{ $data['month'] }}-{{ $data['month_year'] }}</h2>
                    <p class="mt-2">No salary vouchers found for this month.</p>
                </div>
            @endforelse

        @else
            <!-- ========================================== -->
            <!-- FORMAT: STANDARD MASTER MONTHLY REPORT     -->
            <!-- ========================================== -->
            <div class="monthly-sheet bg-white rounded-xl border border-slate-300 p-6 sm:p-8 shadow-sm print:border-none print:shadow-none print:p-0 print:rounded-none">
                <!-- Header -->
                <div class="border-b-2 border-slate-900 pb-3 mb-4 text-center space-y-0.5">
                    <h1 class="text-base sm:text-lg font-black text-slate-950 uppercase tracking-wide">GUJARAT STATE FOREST DEPARTMENT</h1>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-800">{{ $data['division_name'] }}</h2>
                    <h3 class="text-xs font-black text-emerald-900 uppercase tracking-wider pt-0.5">
                        {{ $data['report_title'] }}
                    </h3>
                    <div class="flex flex-wrap justify-between items-center text-[11px] text-slate-700 pt-2 border-t border-slate-300 mt-2 font-semibold gap-2">
                        <span><strong>Month:</strong> {{ $data['month'] }}</span>
                        <span><strong>Payment Mode:</strong> <span class="text-blue-900 font-bold">{{ $data['payment_mode'] }}</span></span>
                        <span><strong>Filters:</strong> {{ $data['selected_items'] }}</span>
                        <span><strong>Date:</strong> {{ $data['generated_at'] }}</span>
                    </div>
                </div>

                @if(in_array($reportType, ['deduction_reports', 'deduction_reports_yearly']))
                    <!-- Itemized Statutory Deductions Register (TDS / Labour Cess / PT) -->
                    <div class="space-y-4 mb-4">
                        <div class="border-b border-slate-300 pb-1">
                            <h4 class="text-xs font-bold text-slate-900 uppercase">1. Schedule of Income Tax (T.D.S.) - Head 8658 00 112 00</h4>
                        </div>
                        <table class="w-full text-xs border border-slate-300 border-collapse mb-3">
                            <thead>
                                <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-300">
                                    <th class="p-1 border border-slate-300 text-center w-8">Sr.</th>
                                    <th class="p-1 border border-slate-300 text-left">Party Name &amp; City</th>
                                    <th class="p-1 border border-slate-300 text-center w-28">PAN Number</th>
                                    <th class="p-1 border border-slate-300 text-right w-28">Taxable Amount (₹)</th>
                                    <th class="p-1 border border-slate-300 text-right w-28 font-bold text-rose-800">IT TDS Recovered (₹)</th>
                                    <th class="p-1 border border-slate-300 text-left w-36">Voucher Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['tds_items'] as $tds)
                                    <tr class="border-b border-slate-200">
                                        <td class="p-1 border border-slate-300 text-center font-bold">{{ $tds['sr_no'] }}</td>
                                        <td class="p-1 border border-slate-300 font-medium">{{ $tds['party_name'] }} ({{ $tds['resident'] }})</td>
                                        <td class="p-1 border border-slate-300 text-center font-mono font-bold">{{ $tds['pan'] }}</td>
                                        <td class="p-1 border border-slate-300 text-right font-mono whitespace-nowrap">₹ {{ number_format($tds['taxable_amount'], 2) }}</td>
                                        <td class="p-1 border border-slate-300 text-right font-mono font-bold text-rose-800 whitespace-nowrap">₹ {{ number_format($tds['tds_amount'], 2) }}</td>
                                        <td class="p-1 border border-slate-300 text-[10px] text-slate-600">{{ $tds['voucher_no'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="border-b border-slate-300 pb-1 pt-2">
                            <h4 class="text-xs font-bold text-slate-900 uppercase">2. Schedule of 1% Labour Welfare Cess - Head 0230</h4>
                        </div>
                        <table class="w-full text-xs border border-slate-300 border-collapse mb-3">
                            <thead>
                                <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-300">
                                    <th class="p-1 border border-slate-300 text-center w-8">Sr.</th>
                                    <th class="p-1 border border-slate-300 text-left">Party Name &amp; City</th>
                                    <th class="p-1 border border-slate-300 text-center w-28">PAN Number</th>
                                    <th class="p-1 border border-slate-300 text-right w-28">Taxable Amount (₹)</th>
                                    <th class="p-1 border border-slate-300 text-right w-28 font-bold text-rose-800">Labour Cess (₹)</th>
                                    <th class="p-1 border border-slate-300 text-left w-36">Voucher Numbers</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['labour_cess_items'] as $lc)
                                    <tr class="border-b border-slate-200">
                                        <td class="p-1 border border-slate-300 text-center font-bold">{{ $lc['sr_no'] }}</td>
                                        <td class="p-1 border border-slate-300 font-medium">{{ $lc['party_name'] }} ({{ $lc['resident'] }})</td>
                                        <td class="p-1 border border-slate-300 text-center font-mono font-bold">{{ $lc['pan'] }}</td>
                                        <td class="p-1 border border-slate-300 text-right font-mono whitespace-nowrap">₹ {{ number_format($lc['taxable_amount'], 2) }}</td>
                                        <td class="p-1 border border-slate-300 text-right font-mono font-bold text-rose-800 whitespace-nowrap">₹ {{ number_format($lc['cess_amount'], 2) }}</td>
                                        <td class="p-1 border border-slate-300 text-[10px] text-slate-600">{{ $lc['voucher_no'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <!-- Master Bills Table -->
                    <table class="w-full text-xs border border-slate-400 border-collapse mb-4">
                        <thead>
                            <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-400">
                                <th class="p-1.5 border border-slate-300 text-center w-10 whitespace-nowrap">Sr.</th>
                                <th class="p-1.5 border border-slate-300 text-center w-20 whitespace-nowrap">Advice No</th>
                                <th class="p-1.5 border border-slate-300 text-center w-20 whitespace-nowrap">Reg No</th>
                                <th class="p-1.5 border border-slate-300 text-left w-32 whitespace-nowrap">Budget Code</th>
                                <th class="p-1.5 border border-slate-300 text-left">Scheme &amp; Particulars</th>
                                <th class="p-1.5 border border-slate-300 text-right w-28 whitespace-nowrap">Gross (₹)</th>
                                <th class="p-1.5 border border-slate-300 text-right w-24 whitespace-nowrap">Deductions (₹)</th>
                                <th class="p-1.5 border border-slate-300 text-right w-28 whitespace-nowrap bg-emerald-50 text-emerald-950 font-bold">Net Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['bills'] as $index => $b)
                                <tr class="border-b border-slate-200">
                                    <td class="p-1.5 border border-slate-300 text-center font-bold whitespace-nowrap">{{ $index + 1 }}</td>
                                    <td class="p-1.5 border border-slate-300 text-center font-mono font-bold text-blue-900 whitespace-nowrap">{{ $b['advice_no'] }}</td>
                                    <td class="p-1.5 border border-slate-300 text-center font-mono text-slate-800 whitespace-nowrap">{{ $b['bill_register_no'] }}</td>
                                    <td class="p-1.5 border border-slate-300 font-mono text-slate-900 whitespace-nowrap">{{ $b['budget_code'] }}</td>
                                    <td class="p-1.5 border border-slate-300">
                                        <span class="font-medium text-slate-950 block">{{ $b['scheme'] }}</span>
                                        <span class="text-[11px] text-slate-600 block">Type: {{ $b['bill_type'] }} | Outward: {{ $b['order_outward_no'] }}</span>
                                    </td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono font-medium whitespace-nowrap">₹ {{ number_format($b['gross_amount'], 2) }}</td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono text-rose-700 whitespace-nowrap">₹ {{ number_format($b['total_deductions'], 2) }}</td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono font-bold text-emerald-950 bg-emerald-50/40 whitespace-nowrap">
                                        ₹ {{ number_format($b['net_amount'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="p-4 text-center text-slate-500">No bill or expenditure records found for this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-100 font-bold text-slate-950 border-t-2 border-slate-900">
                                <td colspan="5" class="p-1.5 border border-slate-300 text-right uppercase">Total Grand Summary:</td>
                                <td class="p-1.5 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format($data['totals']['gross'], 2) }}</td>
                                <td class="p-1.5 border border-slate-300 text-right font-mono font-bold text-rose-800 whitespace-nowrap">₹ {{ number_format($data['totals']['deductions'], 2) }}</td>
                                <td class="p-1.5 border border-slate-300 text-right font-mono font-black text-emerald-950 whitespace-nowrap">₹ {{ number_format($data['totals']['net'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif

                <!-- Official Signatures -->
                <div class="signatures-block grid grid-cols-3 gap-6 pt-6 text-center text-xs font-bold text-slate-900">
                    <div class="px-2">
                        <div class="border-t-2 border-slate-800 pt-1.5">
                            <div>મુખ્ય હિસાબનીશ (Head Accountant)</div>
                            <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                        </div>
                    </div>
                    <div class="px-2">
                        <div class="border-t-2 border-slate-800 pt-1.5">
                            <div>અધીક્ષક (Superintendent)</div>
                            <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                        </div>
                    </div>
                    <div class="px-2">
                        <div class="border-t-2 border-slate-800 pt-1.5">
                            <div>નાયબ વન સંરક્ષક (Dy. Conservator of Forests)</div>
                            <div class="text-[11px] font-semibold text-slate-700">{{ $data['division_name'] }}</div>
                        </div>
                    </div>
                </div>

            </div>
        @endif

    </div>

    <script>
        if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
            window.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => window.print(), 300);
            });
        }
    </script>
</body>
</html>
