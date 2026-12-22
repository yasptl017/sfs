<x-layouts.admin title="Summary Reports | Forest Inventory" heading="Summary Reports" subheading="Division Finance System - Scheme & Grant vs Expenditure Analysis">
    <style>
        .summary-action {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            width: 100%;
            text-align: left;
            padding: 0.9rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            box-shadow: 0 1px 2px rgb(15 23 42 / 0.05);
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease, transform 150ms ease;
        }
        .summary-action:hover {
            border-color: #34d399;
            box-shadow: 0 4px 12px rgb(16 185 129 / 0.15);
            transform: translateY(-1px);
        }
        .summary-action:focus-visible {
            outline: 3px solid rgb(16 185 129 / 0.35);
            outline-offset: 2px;
        }
        .summary-action.is-active {
            border-color: #059669;
            background-color: #ecfdf5;
            box-shadow: 0 4px 14px rgb(16 185 129 / 0.2);
        }
        .summary-action .num {
            display: grid;
            place-items: center;
            height: 2.1rem;
            width: 2.1rem;
            flex: 0 0 auto;
            border-radius: 0.6rem;
            font-weight: 800;
            font-size: 0.95rem;
            background-color: #f1f5f9;
            color: #475569;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .summary-action.is-active .num {
            background-color: #059669;
            color: #ffffff;
        }
        .summary-action .title {
            font-weight: 700;
            font-size: 0.9rem;
            color: #0f172a;
            line-height: 1.2;
        }
        .summary-action .desc {
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 0.15rem;
            line-height: 1.25;
        }
        .summary-action .chev {
            margin-left: auto;
            flex: 0 0 auto;
            color: #cbd5e1;
            transition: color 150ms ease, transform 150ms ease;
        }
        .summary-action:hover .chev { transform: translateX(2px); }
        .summary-action.is-active .chev { color: #059669; }
        @media (prefers-reduced-motion: reduce) {
            .summary-action { transition: none; }
            .summary-action:hover { transform: none; }
        }
    </style>

    <div class="space-y-6" id="summaryReportModule"
        data-preview-url="{{ route('division.summary-reports.preview') }}"
        data-print-url="{{ route('division.summary-reports.print') }}">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('reports.index') }}">
                <span aria-hidden="true">&larr;</span> Reports &amp; Statements
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-100 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600">
                <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                {{ $divisionUser->name }}
            </span>
        </div>

        <!-- Control Form Card -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-200 bg-gradient-to-r from-emerald-50 via-white to-white px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-emerald-100 bg-white text-emerald-700 shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v6h6M10 13h6M10 17h6"/></svg>
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-slate-950">Generate &amp; download summary reports</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-5 text-slate-600">Pick a month and payment mode, then choose a report to preview it live below. Use <span class="font-semibold text-slate-700">Print Full Report</span> to open the print / PDF view.</p>
                    </div>
                </div>
            </div>

            <form id="summaryReportForm" method="GET" action="{{ route('division.summary-reports.print') }}" target="_blank" class="space-y-6 p-5 sm:p-6">
                <input type="hidden" name="report_type" id="reportTypeInput" value="{{ $selectedReportType }}">

                <!-- Month and Payment Mode Filters -->
                <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 md:grid-cols-2">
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
                        <select id="payment_mode" name="payment_mode" class="form-select">
                            @foreach($paymentModes as $pm)
                                <option value="{{ $pm }}" @selected($selectedPaymentMode === $pm)>{{ $pm }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 3 Report action cards -->
                <div>
                    <h3 class="mb-3 text-sm font-semibold text-slate-700">Choose a report</h3>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        <button type="button" class="summary-action" data-type="summary_abstract" onclick="triggerSummaryDownload('summary_abstract')">
                            <span class="num">1</span>
                            <span class="min-w-0">
                                <span class="title block">Abstract of Summary Report</span>
                                <span class="desc block">Scheme &amp; grant vs expenditure abstract</span>
                            </span>
                            <svg class="chev h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg>
                        </button>

                        <button type="button" class="summary-action" data-type="summary_merged_salary" onclick="triggerSummaryDownload('summary_merged_salary')">
                            <span class="num">2</span>
                            <span class="min-w-0">
                                <span class="title block">Summary (Merged with Salary)</span>
                                <span class="desc block">Full summary including salary heads</span>
                            </span>
                            <svg class="chev h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg>
                        </button>

                        <button type="button" class="summary-action" data-type="summary_only_lc" onclick="triggerSummaryDownload('summary_only_lc')">
                            <span class="num">3</span>
                            <span class="min-w-0">
                                <span class="title block">Summary (Only LC - Work)</span>
                                <span class="desc block">Work (LC) items only, salary excluded</span>
                            </span>
                            <svg class="chev h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                    <p class="mt-3 text-xs font-medium text-emerald-900">
                        ✨ ઉપરના કોઈપણ રિપોર્ટ પર ક્લિક કરીને ઓનલાઇન લાઈવ પ્રિવ્યુ જુઓ અથવા પ્રિન્ટ / પીડીએફ સેવ કરો.
                    </p>
                </div>
            </form>
        </section>

        <!-- Live Preview Section -->
        <section id="summaryPreviewSection" class="rounded-xl border border-emerald-100 bg-white shadow-sm overflow-hidden mt-8">
            <div class="flex flex-wrap items-center justify-between border-b border-emerald-100 px-5 py-4 bg-emerald-50/40 gap-3">
                <div class="flex items-center gap-3">
                    <span id="previewReportBadge" class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Summary Abstract
                    </span>
                    <h3 id="previewTitle" class="text-base font-semibold text-slate-950">Summary Report Preview</h3>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnPrintCurrentPreview" class="primary-button text-xs py-1.5 px-4 bg-emerald-700 hover:bg-emerald-800 flex items-center gap-1.5 font-bold shadow-sm">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd" />
                        </svg>
                        <span>Print Full Report</span>
                    </button>
                </div>
            </div>

            <div id="summarySheetContainer" class="p-6 sm:p-8 bg-white overflow-x-auto space-y-6">
                <!-- Rendered dynamically -->
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('summaryReportForm');
            const monthSelect = document.getElementById('month');
            const paymentModeSelect = document.getElementById('payment_mode');
            const reportTypeInput = document.getElementById('reportTypeInput');

            const previewSection = document.getElementById('summaryPreviewSection');
            const previewSheetContainer = document.getElementById('summarySheetContainer');
            const previewReportBadge = document.getElementById('previewReportBadge');
            const previewTitle = document.getElementById('previewTitle');
            const btnPrintCurrentPreview = document.getElementById('btnPrintCurrentPreview');

            const formatMoney = (amount) => {
                return '₹ ' + Number(amount || 0).toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            };

            const reportButtons = Array.from(document.querySelectorAll('.summary-action'));
            const setActiveButton = (type) => {
                reportButtons.forEach(btn => {
                    const active = btn.dataset.type === type;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            };

            window.triggerSummaryDownload = function (type) {
                reportTypeInput.value = type;
                setActiveButton(type);
                loadPreviewData(type);
            };

            btnPrintCurrentPreview.addEventListener('click', function () {
                form.submit();
            });

            monthSelect.addEventListener('change', () => loadPreviewData(reportTypeInput.value));
            paymentModeSelect.addEventListener('change', () => loadPreviewData(reportTypeInput.value));

            async function loadPreviewData(type = 'summary_abstract') {
                const previewUrl = document.getElementById('summaryReportModule').dataset.previewUrl;

                try {
                    const response = await fetch(previewUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            month: monthSelect.value,
                            payment_mode: paymentModeSelect.value,
                            report_type: type
                        })
                    });

                    if (!response.ok) throw new Error('Preview failed');
                    const json = await response.json();
                    if (json.success) {
                        renderPreview(json.data);
                    }
                } catch (e) {
                    console.error(e);
                }
            }

            function renderPreview(data) {
                previewSection.classList.remove('hidden');
                previewReportBadge.textContent = ({
                    summary_abstract: 'Summary abstract',
                    summary_merged_salary: 'Summary with salary',
                    summary_only_lc: 'Summary (LC work only)'
                })[data.report_type] || data.report_type;
                previewTitle.textContent = `${data.report_title} (${data.month} - ${data.payment_mode})`;

                if (data.report_type === 'summary_abstract') {
                    let sectionsHtml = '';
                    data.sections.forEach(sec => {
                        let rows = '';
                        sec.schemes.forEach(sch => {
                            rows += `
                                <tr class="border-b border-slate-200 hover:bg-slate-50/50 text-xs">
                                    <td class="p-2 border border-slate-300 font-medium text-slate-900">${sch.name}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.sanctioned)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.released)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.last_month)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.current_month)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono font-bold text-emerald-950 bg-emerald-50/40 whitespace-nowrap">${formatMoney(sch.total_exp)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.rem_req)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(sch.total_req)}</td>
                                    <td class="p-2 border border-slate-300 text-center font-mono font-semibold">${sch.pct_sanctioned}%</td>
                                    <td class="p-2 border border-slate-300 text-center font-mono font-semibold">${sch.pct_released}%</td>
                                </tr>
                            `;
                        });

                        rows += `
                            <tr class="bg-slate-100 font-bold text-slate-950 border-b-2 border-slate-400 text-xs">
                                <td class="p-2 border border-slate-300 text-right uppercase">${sec.demand_key} Total:</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.sanctioned)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.released)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.last_month)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.current_month)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black text-emerald-950 bg-emerald-100/50 whitespace-nowrap">${formatMoney(sec.subtotal.total_exp)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.rem_req)}</td>
                                <td class="p-2 border border-slate-300 text-right font-mono font-black whitespace-nowrap">${formatMoney(sec.subtotal.total_req)}</td>
                                <td class="p-2 border border-slate-300 text-center font-mono font-black">${sec.subtotal.pct_sanctioned}%</td>
                                <td class="p-2 border border-slate-300 text-center font-mono font-black">${sec.subtotal.pct_released}%</td>
                            </tr>
                        `;

                        sectionsHtml += rows;
                    });

                    previewSheetContainer.innerHTML = `
                        <div class="border-b-2 border-slate-900 pb-3 mb-4 text-center">
                            <h2 class="text-base sm:text-lg font-black text-slate-950 uppercase">${data.division_name}</h2>
                            <h3 class="text-sm font-extrabold text-emerald-900">${data.report_title}</h3>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs border border-slate-300 border-collapse">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-900 font-bold border-b border-slate-400">
                                        <th class="p-2 border border-slate-300 text-left">Scheme</th>
                                        <th class="p-2 border border-slate-300 text-right">Sanctioned Grant</th>
                                        <th class="p-2 border border-slate-300 text-right">Released Grant</th>
                                        <th class="p-2 border border-slate-300 text-right">Expenditure Upto Last Month</th>
                                        <th class="p-2 border border-slate-300 text-right">Expenditure of Current Month</th>
                                        <th class="p-2 border border-slate-300 text-right bg-emerald-50 text-emerald-950">Total Expenditure</th>
                                        <th class="p-2 border border-slate-300 text-right">Remaining Requirement</th>
                                        <th class="p-2 border border-slate-300 text-right">Total Requirement</th>
                                        <th class="p-2 border border-slate-300 text-center">% of Sanc.</th>
                                        <th class="p-2 border border-slate-300 text-center">% of Rel.</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${sectionsHtml}
                                    <tr class="bg-emerald-100/70 font-black text-slate-950 border-t-2 border-slate-900 text-xs">
                                        <td class="p-2.5 border border-slate-300 text-right uppercase">Grand Total:</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.sanctioned)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.released)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.last_month)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.current_month)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono text-emerald-950 whitespace-nowrap">${formatMoney(data.grand_totals.total_exp)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.rem_req)}</td>
                                        <td class="p-2.5 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(data.grand_totals.total_req)}</td>
                                        <td class="p-2.5 border border-slate-300 text-center font-mono">${data.grand_totals.pct_sanctioned}%</td>
                                        <td class="p-2.5 border border-slate-300 text-center font-mono">${data.grand_totals.pct_released}%</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    let groupsHtml = '';
                    data.groups.forEach(g => {
                        let rows = '';
                        g.items.forEach(it => {
                            rows += `
                                <tr class="border-b border-slate-200 text-xs">
                                    <td class="p-2 border border-slate-300 text-center font-bold">${it.sr_no}</td>
                                    <td class="p-2 border border-slate-300 font-semibold">${it.item}</td>
                                    <td class="p-2 border border-slate-300">${it.obj_class}</td>
                                    <td class="p-2 border border-slate-300 font-medium">${it.model}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.allotment)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.p_exp)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.c_exp)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono font-bold text-emerald-950 bg-emerald-50/40 whitespace-nowrap">${formatMoney(it.total_exp)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.tot_req)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.req_change)}</td>
                                    <td class="p-2 border border-slate-300 text-right font-mono whitespace-nowrap">${formatMoney(it.rem_req)}</td>
                                </tr>
                            `;
                        });

                        groupsHtml += `
                            <div class="mb-6">
                                <div class="bg-slate-100 p-2 border border-slate-300 font-bold text-emerald-950 text-xs mb-1">
                                    Operating Head: ${g.operating_head}
                                </div>
                                <table class="w-full text-xs border border-slate-300 border-collapse mb-2">
                                    <thead>
                                        <tr class="bg-slate-50 text-slate-800 font-bold border-b border-slate-300">
                                            <th class="p-2 border border-slate-300 text-center w-8">Sr.</th>
                                            <th class="p-2 border border-slate-300 text-left">Item</th>
                                            <th class="p-2 border border-slate-300 text-left">Object Class</th>
                                            <th class="p-2 border border-slate-300 text-left">Model / Sub Head</th>
                                            <th class="p-2 border border-slate-300 text-right">Allotment</th>
                                            <th class="p-2 border border-slate-300 text-right">P_Exp</th>
                                            <th class="p-2 border border-slate-300 text-right">C_Exp</th>
                                            <th class="p-2 border border-slate-300 text-right bg-emerald-50 text-emerald-950">Total_Exp</th>
                                            <th class="p-2 border border-slate-300 text-right">Total Requirement</th>
                                            <th class="p-2 border border-slate-300 text-right">Change In Req</th>
                                            <th class="p-2 border border-slate-300 text-right">Remaining Req</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${rows}
                                        <tr class="bg-slate-100 font-bold text-slate-950">
                                            <td colspan="4" class="p-2 border border-slate-300 text-right uppercase">Total:</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.allotment)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.p_exp)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.c_exp)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-black text-emerald-950 whitespace-nowrap">${formatMoney(g.totals.total_exp)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.tot_req)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.req_change)}</td>
                                            <td class="p-2 border border-slate-300 text-right font-mono font-bold whitespace-nowrap">${formatMoney(g.totals.rem_req)}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        `;
                    });

                    previewSheetContainer.innerHTML = `
                        <div class="border-b-2 border-slate-900 pb-3 mb-4 text-center">
                            <h2 class="text-base sm:text-lg font-black text-slate-950 uppercase">${data.division_name}</h2>
                            <h3 class="text-sm font-extrabold text-emerald-900">${data.report_title}</h3>
                        </div>
                        ${groupsHtml}
                    `;
                }
            }

            // Initial preview load
            const initialType = reportTypeInput.value || 'summary_abstract';
            setActiveButton(initialType);
            loadPreviewData(initialType);
        });
    </script>
</x-layouts.admin>
