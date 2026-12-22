<x-layouts.admin title="Monthly Reports | Forest Inventory" heading="Monthly Reports" subheading="Division Finance System - Generate & Download Statutory Monthly Accounts">
    <style>
        .monthly-multiselect {
            min-height: 9rem;
            background-image: none;
        }
        .monthly-report-action {
            display: flex;
            width: 100%;
            min-height: 4.25rem;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            text-align: left;
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
        }
        .monthly-report-action:focus-visible {
            outline: 3px solid rgb(16 185 129 / 0.35);
            outline-offset: 2px;
        }
        @media (prefers-reduced-motion: reduce) {
            .monthly-report-action {
                transition: none;
            }
        }
    </style>

    <div class="space-y-6" id="monthlyReportModule"
        data-schemes-url="{{ route('division.monthly-reports.schemes') }}"
        data-preview-url="{{ route('division.monthly-reports.preview') }}"
        data-print-url="{{ route('division.monthly-reports.print') }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('reports.index') }}">
                <span aria-hidden="true">&larr;</span> Reports &amp; Statements
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                Financial year {{ \App\Support\CurrentFinancialYear::model()->code }}
            </span>
        </div>

        <div class="flex justify-end">
            <a href="{{ route('reports.centre') }}" class="secondary-button">Browse Reports Centre</a>
        </div>

        @if(session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-lg font-bold">&times;</button>
            </div>
        @endif

        <div id="monthlyAlertBox" class="hidden rounded-lg border px-4 py-3 text-sm font-semibold shadow-sm"></div>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-white px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-emerald-100 bg-white text-emerald-700 shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h6M10 13h6M10 17h6"/></svg>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Build a monthly statement</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-600">Choose a period and payment mode, then open the statement you need. Reports open in a new tab for printing or download.</p>
                    </div>
                </div>
            </div>

            <form id="monthlyReportForm" method="GET" action="{{ route('division.monthly-reports.print') }}" target="_blank" class="space-y-6 p-5 sm:p-6">
                <input type="hidden" name="report_type" id="reportTypeInput" value="form_53_abstract">

                <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 md:grid-cols-3">
                    <div>
                        <label for="month" class="form-label">Month</label>
                        <select id="month" name="month" class="form-select">
                            @foreach($months as $m)
                                <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="payment_mode" class="form-label">Payment Mode</label>
                        <select id="payment_mode" name="payment_mode" class="form-select" required>
                            <option value="" @selected(empty($selectedPaymentMode))>Select...</option>
                            <option value="IFMS" @selected($selectedPaymentMode === 'IFMS')>IFMS</option>
                            <option value="SNA" @selected($selectedPaymentMode === 'SNA')>SNA</option>
                        </select>
                    </div>
                    <div class="md:row-span-2">
                        <label id="dynamicFieldLabel" for="dynamic_select" class="form-label">Bill Type</label>
                        <select multiple id="dynamic_select" name="bill_types[]" class="form-select monthly-multiselect" aria-describedby="monthlySelectionHelp"></select>
                        <p id="monthlySelectionHelp" class="mt-2 text-xs leading-5 text-slate-500">એકથી વધુ સિલેક્ટ કરી શકો છો, તો તેનો ભેગો રિપોર્ટ ડાઉનલોડ થશે.</p>
                    </div>
                    <div class="flex items-center gap-2 rounded-lg border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-xs leading-5 text-emerald-900 md:col-span-2">
                        <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11a.75.75 0 0 0-1.5 0v.5a.75.75 0 0 0 1.5 0V7Zm-1.5 3a.75.75 0 0 1 1.5 0v3a.75.75 0 0 1-1.5 0v-3Z" clip-rule="evenodd"/></svg>
                        <span>Use Ctrl or Command to select several options. Clearing the selection includes all options.
                            <strong id="snaScope" hidden>Form-53 Abstract (D-36) always includes all SNA schemes.</strong>
                        </span>
                    </div>
                </div>

                <div class="space-y-5">
                    <section class="space-y-3" aria-labelledby="monthlyStatementsHeading">
                        <div>
                            <h3 id="monthlyStatementsHeading" class="text-sm font-bold uppercase tracking-wide text-slate-700">Monthly Statements</h3>
                            <p class="mt-1 text-xs text-slate-500">Statutory forms and month-end reconciliation.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <button type="button" class="monthly-report-action rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 text-emerald-950 hover:border-emerald-400 hover:bg-emerald-50" onclick="triggerReportDownload('form_53_abstract')">
                                <span><span class="block font-bold">Form-53 Abstract</span><span class="mt-1 block text-xs font-normal text-emerald-800">Monthly abstract and D-36 details</span></span>
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('form_53_new')">
                                <span><span class="block font-bold">Form-53 New</span><span class="mt-1 block text-xs font-normal text-slate-500">Generate the new Form-53 statement</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('reconciliation')">
                                <span><span class="block font-bold">Reconciliation</span><span class="mt-1 block text-xs font-normal text-slate-500">Compare treasury and voucher figures</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </section>

                    <section class="space-y-3" aria-labelledby="deductionReportsHeading">
                        <div>
                            <h3 id="deductionReportsHeading" class="text-sm font-bold uppercase tracking-wide text-slate-700">Deductions &amp; Statutory Payments</h3>
                            <p class="mt-1 text-xs text-slate-500">Tax, contribution and electronic payment reports.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('deduction_reports')">
                                <span><span class="block font-bold">Deduction Reports</span><span class="mt-1 block text-xs font-normal text-slate-500">Monthly deductions by selected bill type</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('deduction_reports_yearly')">
                                <span><span class="block font-bold">Deduction Reports Yearly (વાર્ષિક)</span><span class="mt-1 block text-xs font-normal text-slate-500">Year-to-date deduction summary</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('gpf_nps_reports')">
                                <span><span class="block font-bold">GPF &amp; NPS Reports</span><span class="mt-1 block text-xs font-normal text-slate-500">Contribution statements for GPF and NPS</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('epayment_report')">
                                <span><span class="block font-bold">ePayment Report</span><span class="mt-1 block text-xs font-normal text-slate-500">Electronic payment details for the period</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('challan_report')">
                                <span><span class="block font-bold">Challan Report</span><span class="mt-1 block text-xs font-normal text-slate-500">View challan-related monthly details</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('pay_slips')">
                                <span><span class="block font-bold">Pay Slips</span><span class="mt-1 block text-xs font-normal text-slate-500">Generate employee payment slips</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </section>

                    <section class="space-y-3" aria-labelledby="rangeReportsHeading">
                        <div>
                            <h3 id="rangeReportsHeading" class="text-sm font-bold uppercase tracking-wide text-slate-700">Range Reports</h3>
                            <p class="mt-1 text-xs text-slate-500">Statements grouped by range within the Division.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <button type="button" class="monthly-report-action rounded-lg border border-slate-200 bg-white p-4 text-left text-slate-800 shadow-sm hover:border-emerald-300 hover:bg-emerald-50/40" onclick="triggerReportDownload('range_reports')">
                                <span><span class="block font-bold">Range Reports</span><span class="mt-1 block text-xs font-normal text-slate-500">Generate reports for subordinate ranges</span></span>
                                <svg class="h-4 w-4 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.69L10.22 5.03a.75.75 0 1 1 1.06-1.06l5.5 5.5a.75.75 0 0 1 0 1.06l-5.5 5.5a.75.75 0 1 1-1.06-1.06l4.22-4.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                    </section>
                </div>
            </form>
        </section>

        <p id="previewStatus" role="status" class="text-sm font-semibold text-slate-700"></p>
        <section id="monthlyPreviewSection" class="hidden rounded-xl border border-emerald-100 bg-white shadow-sm overflow-hidden mt-8">
            <div class="flex flex-wrap items-center justify-between border-b border-emerald-100 px-5 py-4 bg-emerald-50/40 gap-3">
                <div class="flex items-center gap-3">
                    <span id="previewReportBadge" class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Form-53 Abstract
                    </span>
                    <h3 id="previewTitle" class="text-base font-semibold text-slate-950">Monthly Report Preview</h3>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnPrintCurrentPreview" class="primary-button text-xs py-1.5 px-4 bg-emerald-700 hover:bg-emerald-800 flex items-center gap-1.5">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd" />
                        </svg>
                        <span>Print Full Report</span>
                    </button>
                    <button type="button" id="btnClosePreview" aria-label="Close preview" class="text-slate-400 hover:text-slate-700 text-xl font-bold px-2">
                        &times;
                    </button>
                </div>
            </div>

            <!-- Preview Sheet Container -->
            <div id="monthlySheetContainer" class="p-6 sm:p-8 bg-white overflow-x-auto space-y-6">
                <!-- Rendered dynamically by JavaScript -->
            </div>
        </section>

        <!-- Section 3: Recent Reports Generated Summary Table -->
        <section class="rounded-lg border border-emerald-100 bg-white shadow-sm overflow-hidden mt-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-emerald-100 px-5 py-4 gap-3 bg-white">
                <div>
                    <h2 class="text-base font-semibold text-slate-950">Recent Monthly Statements &amp; Reports</h2>
                    <p class="mt-1 text-sm text-slate-500">Summary of recent monthly finance reports compiled for division treasury.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table w-full text-left">
                    <thead>
                        <tr>
                            <th class="w-16 text-center">Sr.</th>
                            <th>Month</th>
                            <th>Mode</th>
                            <th>Report Type</th>
                            <th class="text-center">Bills Count</th>
                            <th class="text-right">Gross Claimed (₹)</th>
                            <th class="text-right">Net Disbursed (₹)</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentReports as $index => $item)
                            <tr class="transition-colors hover:bg-emerald-50/40">
                                <td class="text-center font-bold text-slate-900">{{ $index + 1 }}</td>
                                <td>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        {{ $item['month'] }}
                                    </span>
                                </td>
                                <td>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold {{ $item['mode'] === 'IFMS' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        {{ $item['mode'] }}
                                    </span>
                                </td>
                                <td class="font-semibold text-slate-950">{{ $item['type'] }}</td>
                                <td class="text-center font-semibold text-slate-800">{{ $item['bills_count'] }} Bills</td>
                                <td class="text-right font-semibold text-slate-900">₹ {{ number_format($item['gross'], 2) }}</td>
                                <td class="text-right font-extrabold text-emerald-900">₹ {{ number_format($item['net'], 2) }}</td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" class="secondary-button min-h-7 px-2.5 py-0.5 text-xs"
                                            onclick="triggerDirectMonthlyPrint('{{ $item['month'] }}', '{{ $item['mode'] }}', 'form_53_abstract')">
                                            Print
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center">
                                    <div class="mx-auto max-w-sm">
                                        <p class="font-semibold text-slate-700">No recent statements to show</p>
                                        <p class="mt-1 text-sm text-slate-500">Generated statement summaries will appear here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Dynamic JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('monthlyReportForm');
            const monthSelect = document.getElementById('month');
            const paymentModeSelect = document.getElementById('payment_mode');
            const dynamicFieldLabel = document.getElementById('dynamicFieldLabel');
            const dynamicSelect = document.getElementById('dynamic_select');
            const reportTypeInput = document.getElementById('reportTypeInput');

            const previewSection = document.getElementById('monthlyPreviewSection');
            const previewSheetContainer = document.getElementById('monthlySheetContainer');
            const previewReportBadge = document.getElementById('previewReportBadge');
            const previewTitle = document.getElementById('previewTitle');
            const btnPrintCurrentPreview = document.getElementById('btnPrintCurrentPreview');
            const btnClosePreview = document.getElementById('btnClosePreview');

            const ifmsOptions = @json($ifmsBillTypes);
            const snaOptions = @json($snaSchemes);
            const initialBillTypes = @json($selectedBillTypes);
            const initialSchemes = @json($selectedSchemes);
            let useInitialSelections = true;

            const formatMoney = (amount) => {
                return '₹ ' + Number(amount || 0).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            };

            // Dynamic Option Renderer based on Payment Mode
            function updateDynamicOptions() {
                const mode = paymentModeSelect.value;
                const selectedItems = useInitialSelections ? (mode === 'SNA' ? initialSchemes : initialBillTypes) : [];
                dynamicSelect.innerHTML = '';
                dynamicSelect.name = mode === 'SNA' ? 'schemes[]' : 'bill_types[]';

                if (mode === 'IFMS') {
                    dynamicFieldLabel.textContent = 'Bill Type:';
                    ifmsOptions.forEach(opt => {
                        const option = document.createElement('option');
                        option.value = opt;
                        option.textContent = opt;
                        option.selected = selectedItems.length === 0 || selectedItems.includes(opt);
                        dynamicSelect.appendChild(option);
                    });
                } else if (mode === 'SNA') {
                    dynamicFieldLabel.textContent = 'Scheme:';
                    snaOptions.forEach(opt => {
                        const option = document.createElement('option');
                        option.value = opt;
                        option.textContent = opt;
                        option.selected = selectedItems.length === 0 || selectedItems.includes(opt);
                        dynamicSelect.appendChild(option);
                    });
                } else {
                    dynamicFieldLabel.textContent = 'Bill Type:';
                }
                document.getElementById('snaScope').hidden = mode !== 'SNA';
                useInitialSelections = false;
            }

            paymentModeSelect.addEventListener('change', function () {
                updateDynamicOptions();
                loadPreviewData(reportTypeInput.value);
            });

            dynamicSelect.addEventListener('change', () => loadPreviewData(reportTypeInput.value));
            monthSelect.addEventListener('change', function () {
                loadPreviewData(reportTypeInput.value);
            });

            btnClosePreview.addEventListener('click', function () {
                previewSection.classList.add('hidden');
            });

            btnPrintCurrentPreview.addEventListener('click', function () {
                form.requestSubmit();
            });

            // Action Trigger for 10 report types
            window.triggerReportDownload = function (type) {
                reportTypeInput.value = type;
                form.requestSubmit();
                loadPreviewData(type);
            };

            const previewStatus = document.getElementById('previewStatus');
            let activePreview;
            async function loadPreviewData(type = 'form_53_abstract') {
                activePreview?.abort();
                previewSection.classList.add('hidden');
                if (!paymentModeSelect.value) {
                    previewStatus.textContent = 'Choose a payment mode to preview a report.';
                    return;
                }
                activePreview = new AbortController();
                const { signal } = activePreview;
                previewStatus.textContent = 'Loading preview…';
                const previewUrl = document.getElementById('monthlyReportModule').dataset.previewUrl;
                const selectedItems = Array.from(dynamicSelect.selectedOptions).map(o => o.value);

                try {
                    const response = await fetch(previewUrl, {
                        signal,
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            month: monthSelect.value,
                            payment_mode: paymentModeSelect.value || 'IFMS',
                            bill_types: selectedItems,
                            schemes: selectedItems,
                            report_type: type
                        })
                    });

                    if (!response.ok) throw new Error('Preview request failed');
                    const json = await response.json();
                    if (signal.aborted) return;
                    if (!json.success) throw new Error('No preview');
                    previewStatus.textContent = '';
                    renderPreviewSheet(json.data);
                } catch (e) {
                    if (signal.aborted) return;
                    previewSection.classList.add('hidden');
                    previewStatus.textContent = 'Preview unavailable. Check the filters and reopen the report.';
                }
            }

            function renderPreviewSheet(data) {
                previewSection.classList.remove('hidden');
                previewReportBadge.textContent = data.report_title;
                previewTitle.textContent = `${data.report_title} (${data.month}-${data.month_year} - ${data.payment_mode})`;

                if (data.report_type === 'form_53_abstract') {
                    if (!data.d36_sections?.demands?.length) {
                        previewSheetContainer.textContent = data.totals?.count
                            ? 'Approved bills exist but no D-36 rows were found. Check the budget codes and operating heads with Division.'
                            : 'No expenditure data for this period. Check the financial year, month and payment mode.';
                        return;
                    }
                    let d36Html = '';
                    data.d36_sections.demands.forEach((demand) => {
                        let rows = '';
                        demand.minor_heads.forEach((minor) => {
                            rows += `
                                <tr class="bg-slate-50/80 font-bold text-slate-900 border-t border-b border-slate-300">
                                    <td colspan="3" class="p-1.5 border border-slate-300 font-semibold text-emerald-950 pl-2">
                                        ${minor.name}
                                    </td>
                                    <td colspan="3" class="p-1.5 border border-slate-300 bg-slate-50/50"></td>
                                </tr>
                            `;

                            minor.sub_heads.forEach((sub) => {
                                sub.objects.forEach((obj, oIdx) => {
                                    rows += `
                                        <tr class="border-b border-slate-200">
                                            ${oIdx === 0 ? `
                                                <td rowspan="${sub.objects.length}" class="p-1.5 border border-slate-300 text-center font-bold align-top whitespace-nowrap">${sub.sr_no}</td>
                                                <td rowspan="${sub.objects.length}" class="p-1.5 border border-slate-300 font-semibold text-slate-900 align-top">${sub.name}</td>
                                            ` : ''}
                                            <td class="p-1.5 border border-slate-300 text-slate-800">${obj.name}</td>
                                            <td class="p-1.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(obj.last_month)}</td>
                                            <td class="p-1.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(obj.during_month)}</td>
                                            <td class="p-1.5 border border-slate-300 text-right font-mono font-bold text-emerald-950 bg-emerald-50/30 whitespace-nowrap">${formatMoney(obj.progressive)}</td>
                                        </tr>
                                    `;
                                });

                                rows += `
                                    <tr class="bg-slate-50/60 font-semibold text-slate-900 border-b border-slate-300 text-xs">
                                        <td colspan="3" class="p-1.5 border border-slate-300 text-right pr-2">
                                            <span class="font-bold">Total of Sub-Head: ${sub.name}</span>
                                            <span class="block text-[11px] font-mono text-slate-600">${sub.code}</span>
                                        </td>
                                        <td class="p-1.5 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(sub.total_last_month)}</td>
                                        <td class="p-1.5 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(sub.total_during_month)}</td>
                                        <td class="p-1.5 border border-slate-300 text-right font-mono font-bold text-emerald-950 bg-emerald-50/40 whitespace-nowrap">${formatMoney(sub.total_progressive)}</td>
                                    </tr>
                                `;
                            });

                            rows += `
                                <tr class="bg-slate-100 font-bold text-slate-950 border-b-2 border-slate-400 text-xs">
                                    <td colspan="3" class="p-1.5 border border-slate-300 text-right pr-2">
                                        <span>Total of ${minor.name}</span>
                                        <span class="block text-[11px] font-mono text-slate-600">${minor.code}</span>
                                    </td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(minor.total_last_month)}</td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(minor.total_during_month)}</td>
                                    <td class="p-1.5 border border-slate-300 text-right font-mono font-black text-emerald-950 bg-emerald-50/60 whitespace-nowrap">${formatMoney(minor.total_progressive)}</td>
                                </tr>
                            `;
                        });

                        d36Html += `
                            <div class="border border-slate-300 rounded-lg p-4 mb-6 bg-white shadow-sm">
                                <div class="border-b-2 border-slate-900 pb-2.5 mb-3 text-center space-y-0.5">
                                    <div class="flex justify-between items-center text-xs font-black text-slate-800">
                                        <span class="px-2 py-0.5 bg-slate-100 border border-slate-300 rounded font-mono font-bold text-[11px]">D-36</span>
                                        <span class="uppercase tracking-wide text-xs sm:text-sm font-extrabold text-slate-900">ABSTRACT: ${demand.demand_title}</span>
                                        <span class="text-[11px] font-mono font-semibold">${data.month}-${data.month_year}</span>
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-bold text-slate-800 pt-0.5">
                                        Statement showing the abstract of expenditure figures for the month ${data.month}-${data.month_year}
                                    </h2>
                                    <h3 class="text-xs font-bold text-emerald-950">
                                        Office of Dy. Conservator of Forests, ${data.division_name}
                                    </h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-0.5 text-left text-[11px] text-slate-800 pt-2 border-t border-slate-300 mt-2 font-medium">
                                        <div><strong>Demand No.:</strong> ${demand.demand_no}</div>
                                        <div><strong>Major Head:</strong> ${demand.major_head}</div>
                                        <div><strong>Sector:</strong> ${demand.sector}</div>
                                        <div><strong>Sub Major Head:</strong> ${demand.sub_major_head}</div>
                                        <div><strong>Sub Sector:</strong> ${demand.sub_sector}</div>
                                        <div><strong>Payment Mode:</strong> ${data.payment_mode}</div>
                                    </div>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs border border-slate-300 border-collapse mb-3">
                                        <thead>
                                            <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-400">
                                                <th class="p-1.5 border border-slate-300 text-center w-10 whitespace-nowrap">Sr. No.</th>
                                                <th class="p-1.5 border border-slate-300 text-left w-64">Sub Head</th>
                                                <th class="p-1.5 border border-slate-300 text-left">Object Head</th>
                                                <th class="p-1.5 border border-slate-300 text-right w-28 whitespace-nowrap">Up to Last Month</th>
                                                <th class="p-1.5 border border-slate-300 text-right w-28 whitespace-nowrap">During Month</th>
                                                <th class="p-1.5 border border-slate-300 text-right w-28 whitespace-nowrap font-bold text-emerald-950 bg-emerald-50">Progressive Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${rows}
                                        </tbody>
                                        <tfoot>
                                            <tr class="bg-slate-200 font-bold text-slate-950 border-t-2 border-slate-900 text-xs">
                                                <td colspan="3" class="p-1.5 border border-slate-300 text-right uppercase">Total of ${demand.demand_title}:</td>
                                                <td class="p-1.5 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(demand.total_last_month)}</td>
                                                <td class="p-1.5 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(demand.total_during_month)}</td>
                                                <td class="p-1.5 border border-slate-300 text-right font-mono font-black text-emerald-950 bg-emerald-100/60 whitespace-nowrap">${formatMoney(demand.total_progressive)}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        `;
                    });

                    previewSheetContainer.innerHTML = d36Html;
                    return;
                }

                let tableRows = '';
                data.bills.forEach((b, idx) => {
                    tableRows += `
                        <tr class="border-b border-slate-200">
                            <td class="p-2 border border-slate-300 text-center font-bold">${idx + 1}</td>
                            <td class="p-2 border border-slate-300 font-semibold font-mono text-[11px] text-emerald-900">${b.advice_no}</td>
                            <td class="p-2 border border-slate-300 font-mono text-slate-800">${b.bill_register_no}</td>
                            <td class="p-2 border border-slate-300 font-mono text-slate-900">${b.budget_code}</td>
                            <td class="p-2 border border-slate-300 font-medium text-slate-900">${b.scheme} (${b.bill_type})</td>
                            <td class="p-2 border border-slate-300 text-right font-mono font-bold">${formatMoney(b.gross_amount)}</td>
                            <td class="p-2 border border-slate-300 text-right font-mono text-rose-700">${formatMoney(b.total_deductions)}</td>
                            <td class="p-2 border border-slate-300 text-right font-mono font-extrabold text-emerald-950 bg-emerald-50/50">${formatMoney(b.net_amount)}</td>
                        </tr>
                    `;
                });

                previewSheetContainer.innerHTML = `
                    <div class="border-b-2 border-slate-900 pb-4 text-center space-y-1">
                        <h1 class="text-base sm:text-lg font-black text-slate-950 uppercase">GUJARAT STATE FOREST DEPARTMENT</h1>
                        <h2 class="text-xs sm:text-sm font-bold text-slate-800">${data.division_name}</h2>
                        <h3 class="text-xs font-extrabold text-emerald-900 uppercase tracking-widest pt-1">
                            ${data.report_title} - ${data.month.toUpperCase()}
                        </h3>
                        <div class="flex flex-wrap justify-between items-center text-xs text-slate-700 pt-3 border-t border-slate-200 mt-2 font-semibold gap-2">
                            <span><strong>Month:</strong> ${data.month}</span>
                            <span><strong>Payment Mode:</strong> <span class="text-emerald-900 font-bold">${data.payment_mode}</span></span>
                            <span><strong>Filter:</strong> ${data.selected_items}</span>
                            <span><strong>Date:</strong> ${data.generated_at}</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border border-slate-300 border-collapse">
                            <thead>
                                <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-300">
                                    <th class="p-2 border border-slate-300 text-center w-8">Sr.</th>
                                    <th class="p-2 border border-slate-300 text-center w-24">Advice No</th>
                                    <th class="p-2 border border-slate-300 text-center w-24">Reg No</th>
                                    <th class="p-2 border border-slate-300 text-left w-32">Budget Code</th>
                                    <th class="p-2 border border-slate-300 text-left">Scheme &amp; Classification</th>
                                    <th class="p-2 border border-slate-300 text-right w-28">Gross (₹)</th>
                                    <th class="p-2 border border-slate-300 text-right w-28">Deductions (₹)</th>
                                    <th class="p-2 border border-slate-300 text-right w-28 bg-emerald-50 text-emerald-950 font-bold">Net (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${tableRows}
                                <tr class="bg-slate-100 font-bold text-slate-950">
                                    <td colspan="5" class="p-2 border border-slate-300 text-right uppercase">Total Grand Summary:</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono text-slate-950 font-black">${formatMoney(data.totals.gross)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono text-rose-800 font-black">${formatMoney(data.totals.deductions)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono text-emerald-950 text-sm font-black">${formatMoney(data.totals.net)}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                `;
            }

            // Direct print helper
            window.triggerDirectMonthlyPrint = function (month, mode, type) {
                monthSelect.value = month;
                paymentModeSelect.value = mode;
                updateDynamicOptions();
                triggerReportDownload(type);
            };

            // Initialize options and preview
            updateDynamicOptions();
            loadPreviewData('form_53_abstract');
        });
    </script>
</x-layouts.admin>
