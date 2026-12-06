# Master Refinement Prompt — Gujarat Forest Finance System (DFS + RFS 2026-27)
**Target Stack:** Existing Laravel (PHP 8.x) + MySQL (`utf8mb4_unicode_ci`) + Blade / PDF / Excel  
**Source of Truth:** Complete analysis of 22 DFS (26-27) videos, 8 RFS (25-26) videos, legacy DFS/Generator videos, and live `SF Sabarkantha 26-27` Google Sheets workbooks (`Master Data`, `Master00`, `History00`, `Division RFS`, and Range RFS files).

---

## 0. Instructions for Claude (Audit-First Refinement Protocol)

**IMPORTANT — DO NOT REWRITE FROM SCRATCH:**  
I already have a partially built Laravel + MySQL version of this Forest Finance System, but calculations, workflows, and **especially PDF/Excel output report formats** are not accurately matching the original Google Sheets system.

Follow this strict execution protocol:
1. **Inspect First, Code Second:** Before editing any module, scan my existing `database/migrations`, `app/Models`, `app/Http/Controllers`, `app/Services`, and `resources/views` for that module.
2. **Output a Gap & Bug Report:** List exact mismatches between my current code and this specification (missing columns, wrong data types, broken formulas, missing validations, or clipped PDF layouts).
3. **Preserve Existing Data:** Use additive migrations (`Schema::table(...)`) rather than dropping tables with live data unless I explicitly approve a fresh migration.
4. **Work Module by Module:** Ask me which module (1 through 6) to refine next, or start with **Module 6 (PDF/Excel Output Report Formats)** and **Module 4 (26-27 Process Bill & Expenditure Rules)** if I ask to fix reports/calculations first.
5. **Global Database & Formatting Rules:**
   - **Charset/Collation:** Every table and text column MUST use `utf8mb4` / `utf8mb4_unicode_ci` (Gujarati text appears in `item`, `model`, `work_description`, `details_of_recovery`, `office_order_header`, and remarks).
   - **Precision:** Use `DECIMAL(15, 2)` for all currency amounts, `DECIMAL(15, 4)` for unit rates, and `DECIMAL(12, 3)` / `DECIMAL(14, 5)` for physical targets and quantities. Never use `FLOAT` or `DOUBLE`.
   - **Bank Account Numbers:** Always `VARCHAR(30)` (never `BIGINT`) to preserve leading zeros.
   - **Indian Number Formatting:** Format all currency outputs in Indian numbering format (`12,34,567.00` or rounded whole rupees `12,34,567` where the sheet rounds) using a shared Blade helper `@indianMoney($amount)`.

---

## Module 1: Core Architecture, RBAC, Division Settings & Budget Allotment

### 1.1 Global Financial Year & RBAC
- **`financial_years` table:** `id`, `code` (unique, e.g. `2026-27`), `is_active` (boolean).
  - Store `active_financial_year_id` in session with a top-navbar switcher. Scope ALL queries (`budget_heads`, `range_allotments`, `vouchers`, `lc_entries`, `parties`, `rate_items`, reports) by `active_financial_year_id`.
- **Roles (`users.role` or Spatie Permission):**
  1. `division_admin` (DCF / Division Accountant): Full access to Master Data, Master00, Report00, History00, Allotments, Process Bill, and all 14 Ranges.
  2. `acf` (Assistant Conservator of Forests): Scoped to assigned Ranges (`ranges.acf_user_id` or `acf_ranges` pivot) for voucher verification (`approved_by_acf`).
  3. `range_user` (RFO / Range Clerk): Scoped strictly to `users.range_id` for RFS Voucher Entry, Range Budget, Range Party Reg., and Range Reports.
  4. `voucher_scanner` (Mobile/Clerk Scanner): Lightweight role with access ONLY to `/division/scan-voucher` to scan `unique_code`, mark `received_at_division`, and view `treasury_voucher_no`, `voucher_no_final`, `treasury_approval_date`, and `epayment_code`.

### 1.2 `division_settings` Table (Replaces Generator Data Workbook)
- `id`, `division_name`, `short_code` (`CHAR(3)` uppercase, e.g. `SFS`), `forestry_type` (`Social Forestry`, `Normal Forestry`, `Wildlife Forestry`), `cardex_no`, `circle_name`, `district_name`, `treasury_code`, `ag_office_code`
- `official_email`, `phone_no`, `fax_no`, `remitter_account_no`, `remitter_bank_name`, `remitter_branch_name`
- `dcf_stamp_text` (text), `accountant_name`, `accountant_mobile` (`VARCHAR(10)` — printed on Bank Schedules for error callbacks), `reconciliation_address_en` (text), `reconciliation_address_gu` (text).

### 1.3 `ranges` Table (14 Units for SF Sabarkantha)
- `id`, `range_code` (e.g. `00`..`13`), `name` (unique), `is_division_office` (boolean), `acf_user_id` (nullable FK -> `users.id`), `acf_jurisdiction` (nullable), `rfo_email`, `rfo_mobile`, `sort_order`.
- **Exact Seed Order:** `Division` (`is_division_office=true`), `Himatnagar`, `Idar`, `Vadali`, `Prantij`, `Talod`, `Khedbrahma`, `Vijaynagar`, `Modasa`, `Dhansura`, `Bayad`, `Malpur`, `Meghraj`, `Bhiloda`.

### 1.4 `budget_heads` & `range_allotments` (Replaces 14-Range Matrix in `Budget Allotment`)
- **`budget_heads`:** `id`, `financial_year_id` (FK), `budget_code` (unique per FY, e.g. `A2`, `C26`, `V55`), `operating_head` (`2406/26 Revenue`, `4406/26 Capital`), `scheme`, `object_class` (`Class-1`..`Class-6`), `object_code`, `description`, `item` (text), `model` (text — Gujarati), `scheme_year`, `rate` (`DECIMAL(15,2)`), `circle_target` (`DECIMAL(12,3)`), `circle_allotment` (`DECIMAL(15,2)`), `adjusted_allotment` (`DECIMAL(15,2)`), `salary_or_lc` (`LC`, `Salary`), `payment_mode` (`IFMS`, `PFMS`, `SNA`, `Non-Departmental`), `division_type` (`All`, `SF`), `wing` (`FM`, `D & M`, `Research`, `CFP`, `Manarega`, `W.L.`), `scheme_type` (`Non Tribal`, `Tribal`, `Other`), `actual_ifms_bill_type` (`Contingency`, `Simple Receipt`), `edp_code` (`0201`, `1301`, `2701`, `3801`, `5301`).
  - **Form No. 35 & Voucher Stamp (`સિક્કો`) Accounting Head Columns:** `demand_no`, `sector`, `sub_sector`, `major_head`, `sub_major_head`, `minor_head`, `sub_head`, `detailed_head`.
- **`range_allotments`:** `id`, `budget_head_id` (FK), `range_id` (FK), `phys_target` (`DECIMAL(12,3)`), `allotment_amount` (`DECIMAL(15,2)`). Unique on `['budget_head_id', 'range_id']`.
- **Derived Totals (NEVER store as static columns — compute live):**
  - `pending_target_at_division = circle_target - SUM(range_allotments.phys_target)`
  - `pending_allotment_at_division = adjusted_allotment - SUM(range_allotments.allotment_amount)`

### 1.5 `circle_allotment_histories`, `range_allotment_histories`, `allotment_adjustments` & `lc_entries`
- **`circle_allotment_histories` & `range_allotment_histories`:** Support **positive (`+`) and negative (`-`) deltas** (`target_delta`, `amount_delta`, `allotment_date`, `order_no`, `remarks`, `created_by`).
  - **Guards (Atomic `DB::transaction()`):**
    1. Circle reduction cannot push `adjusted_allotment < SUM(range_allotments.allotment_amount)`.
    2. Range addition cannot exceed `pending_allotment_at_division` (or `pending_target_at_division`).
    3. Range reduction cannot push `range_allotment.allotment_amount < total_voucher_data_entered` for that `(budget_head_id, range_id)`.
- **`allotment_adjustments`:** Transfers `amount` from `from_budget_head_id` to `to_budget_head_id` (`adjusted_allotment`), keeping Division-wide `SUM(adjusted_allotment) == SUM(circle_allotment)`.
- **`lc_entries`:** `financial_year_id`, `scheme`, `object_class`, `lc_order_no`, `lc_date`, `amount`, `remarks`, `created_by`. Live `L.C. Summary` aggregates `SUM(amount)` by `scheme` + `object_class`.

---

## Module 2: Master Registries & Effective-Date Rate Engine

### 2.1 `parties` (Division Party Registration)
- **Auto-Generated Codes:**
  - `tender_code` = `{TypeInitial: S/T/B/E}{ModeInitial: O/N/G}{tender_no}` (e.g., `SO6_23-24`, `TG1`, `EN5`).
  - `party_code` = `{tender_code}/{sr_no}` (unique per FY).
- **Columns:** `sr_no`, `tender_type` (`SOR`, `Tender`, `Bhav Patrak`, `Estimate`), `tender_mode` (`Offline`, `n-Procure`, `GEM`), `tender_no`, `tender_code`, `party_code`, `tender_opening_date`, `range_id` (nullable = `AllRanges`), `round_name` (default `AllRounds`), `small_description`, `party_name`, `pan_no`, `gst_no`, `account_no` (VARCHAR), `bank_name`, `ifsc_code`, `branch_name`, `approved_percent`, `sgst_percent`, `cgst_percent`, `labour_cess_percent`, `deduction_sgst_percent`, `deduction_cgst_percent`, `deduction_labour_cess_percent`, `tds_percent`, `deposit_deduction_percent`, `approval_no`, `approval_date`, `aadhaar_no`, `mobile_no`, `email`, `address`, `tender_validity_upto`, Tender Fee / EMD / Security Deposit fields, `doc_link`, `status` (`Active`, `Inactive`).
- **Strict Validations:**
  - PAN: `/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/`
  - GSTIN: **Required** if `deduction_sgst_percent > 0` or `deduction_cgst_percent > 0` (15-char Indian GSTIN regex).
  - Mobile: 10 digits (no `+91`/`0`). Aadhaar: 12 digits.
- **UI Modes & Downstream Cascade:**
  - **Copy Entry:** Pre-fill from existing `sr_no` into a new `sr_no`.
  - **Edit Entry:** Yellow highlight banner; **lock** `tender_type`, `tender_mode`, `tender_no`, `tender_code`, `party_code`.
  - **CRITICAL CASCADE RULE:** If any financial `%` changes on Edit, flag all **un-advised** vouchers (`advice_no IS NULL`) for that `party_id` with `needs_recalculation = true` (block Advice processing until re-saved). **NEVER alter already-advised vouchers.**

### 2.2 `rate_items` & `rate_item_revisions` (SOR, Tender, Bhav Patrak, Estimate)
- **`rate_items`:** `financial_year_id`, `rate_type`, `tender_code`, `range_id` (nullable = `AllRanges` — supports Range-wise different prices), `sr_no`, `disc_code` (`{tender_code}/{sr_no}`, unique per FY), `place_and_item_name` (Estimate), `particular` (Gujarati text), `unit`, `rate` (`DECIMAL(15,4)`), `quantity`, `amount`, `approval_no_date`, `remarks`, `is_locked`.
- **`rate_item_revisions`:** `rate_item_id`, `effective_date`, `rate` (`DECIMAL(15,4)`).
  - **Lookup Rule:** `RateItem::getRateForDate($workOrderDate)` returns the latest revision where `effective_date <= $workOrderDate` (fallback `rate_items.rate`).
  - **Immutability:** Once used in any voucher, never overwrite historical rates or particulars—add a new revision row instead.

### 2.3 Supporting Registries
- **`daily_wagers`:** `dw_code` (`DW1/1`), `range_id`, `name`, `years_of_service`, `pan_no`, `account_no` (VARCHAR), `bank_name`, `ifsc_code`, `branch_name`, `cpf_no`, `gpf_no`, `cpf_percent` (auto-calculated in salary; GPF is manual).
- **`places` (Plots):** `range_id`, `round_name` (allow `'-'`), `beat_name` (allow `'-'`), `place_name` (**globally unique per Division** so Plot-wise expenditure never mixes plots), `area_ha`, `plantation_year`.
- **`banks`:** `bank_name`, `cheque_issue_to` (default `"THE MANAGER " . strtoupper($bank_name)`), `is_special_mode` (`Party Cheque`, `D.D.` — skips Account/IFSC/Branch requirement).
- **`vehicles`:** `range_id`, `vehicle_model_name`, `vehicle_no` (strict regex `/^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/`, no spaces), `holding_officer`.
- **`districts` & `talukas`:** Include `district_code` and `taluka_code` (for DBT reports); selecting Taluka auto-fills District.

---

## Module 3: Range Finance System (RFS) & Voucher Entry Engine

### 3.1 `vouchers`, `voucher_items` & `range_parties`
- **`vouchers`:** Unified table for all 14 Ranges (`financial_year_id`, `range_id`, `sr_no`, `unique_code`, `entry_type`, `budget_head_id`, `party_id`, `vehicle_id`, `tender_code`, `entry_month`, `docket_no`, `round_name`, `beat_name`, `place_name`, `area_ha`, `description`, `bill_no`, `bill_date`, `register_name`, `register_page_no`, `remarks_by_rfo`, gross/tax/deduction/net columns, Division/ACF/Rejection fields, 26-27 Advice/IFMS/Treasury/UTR/Final Voucher fields, `needs_recalculation`).
- **`voucher_items` (Child Table — eliminates manual "Update Itemwise" script):**
  `voucher_id`, `rate_item_id`, `disc_code`, `work_description`, `work_order_no`, `work_order_date`, `work_start_date`, `work_end_date`, `no_of_unit` (`DECIMAL(14,5)`), `unit`, `rate` (`DECIMAL(15,4)`), `amount` (`DECIMAL(15,2)`).
- **`range_parties`:** Range-level parties for `Free Entry` bills.

### 3.2 Exact Voucher Calculations & Validations
- **Calculation Chain:**
  1. `sub_total = SUM(voucher_items.amount)`
  2. `amount_as_per_approved_rate = sub_total * (approved_percent / 100)`
  3. `sgst`, `cgst`, `labour_cess` = `round(amount_as_per_approved_rate * pct / 100)`
  4. `payable_total_amount = round(amount_as_per_approved_rate + sgst + cgst + igst + labour_cess + adjustment_amount)`
  5. `deduction_sgst`, `deduction_cgst`, `tds`, `deposit_deduction`, `deduction_labour_cess` = `round(amount_as_per_approved_rate * pct / 100)`
  6. `total_deduction = SUM(all deductions)`
  7. `net_amount = payable_total_amount - total_deduction`
- **Hard Guards:**
  - `work_start_date >= work_order_date` and `work_end_date >= work_start_date`.
  - No duplicate `disc_code` within the same voucher.
  - Block save if `payable_total_amount > remaining_range_allotment` OR `payable_total_amount > remaining_party_limit`.
  - **Dead Stock Auto-Tag:** Any voucher where `register_name LIKE 'D%'` automatically appears in **Dead Stock Data**.
  - **Edit/Delete Lock:** Block Range Edit/Delete if `received_at_division IS NOT NULL` OR `advice_no IS NOT NULL`.

---

## Module 4: 26-27 Treasury / IFMS Process Bill & Accounting Rules

### 4.1 CRITICAL 26-27 Expenditure & Status Accounting Rules (Fix All Dashboard Mismatches)
Audit every dashboard, LC Sheet, Wing-wise Report, and RNG Budget query to enforce these exact definitions:
- **Data Entered Till Now** = `SUM(payable_total_amount)` of all non-rejected vouchers.
- **Pending at Range** = `received_at_division IS NULL AND advice_no IS NULL`.
- **Pending at Division** = `received_at_division IS NOT NULL AND advice_no IS NULL`.
- **Pending at Treasury** = `advice_no IS NOT NULL AND (treasury_status IS NULL OR treasury_status IN ('Pending', 'Query'))`.
- **Expenditure Booked** = **ONLY** vouchers where `treasury_status = 'Approved'` (i.e. `treasury_voucher_no IS NOT NULL`). Generating an Advice does **NOT** count as Expenditure Booked.

### 4.2 4-Step Process Bill Workflow
1. **Load & Verify (`Process Bill Part-1`):**
   - Filter by `Simple Receipt`, `Contingency`, `Non-Departmental/SNA`, or `IFMS (Simple Receipt + Contingency)`.
   - Block any voucher where `needs_recalculation = true`.
   - Group selected vouchers by `Scheme + Object Class` into auto-numbered Advices (`advice_no`).
   - **LC-in-Hand Guard:** Per `Scheme + Object Class`, compare `LC in Hand` vs `Selected Total`; highlight red and block if `Selected > LC in Hand`.
   - Require `bill_register_no` and `bill_order_outward_no` per Advice; show `edp_code`-wise totals.
   - On submit: assign `advice_no`, `advice_date`, `bill_register_no`, `bill_order_outward_no`, set `treasury_status = 'Pending'`, and prompt to download non-zero Deduction Reports.
2. **Update GST Challan No.:** List only Advices with GST > 0; save `gst_challan_no` to all vouchers in that Advice.
3. **Download Bill Report Pack:** (a) GST Report only, (b) Deduction Reports, (c) Full Pack: **Office Order PDF**, **Treasury Payment Report**, **Range-wise Treasury Payment Report**, **Detail Posting Report**.
4. **Add Treasury Details / Delete Advice:**
   - **Query:** Set `treasury_status = 'Query'`, `treasury_return_date`, `reason_of_return`.
   - **Approved:** Set `treasury_status = 'Approved'`, `treasury_voucher_no`, `treasury_approval_date`, `treasury_approval_month`, `epayment_code`, `utr_no` (preserve existing `gst_challan_no`—never force re-entry).
   - **Delete Advice:** Nullify all advice, bill register, outward, GST challan, and treasury fields without deleting the vouchers.
5. **Optional Bank Cheque / NEFT Flow (Non-Departmental / SNA):** Group Advice vouchers into `SBI`, `Gramin Bank`, `D.D.`, and `NEFT (All Other Banks)`, assign cheque numbers per group, and export Bank Schedules.

### 4.3 `office_order_settings` Table
- `office_order_header` (Gujarati address), `recipient_type` (`account_branch` vs `treasury_officer`), `dcf_stamp_count` (`1` or `2`), `account_branch_sign_count` (`0`, `1`, or `2`), `gst_challan_display` (`separate` vs `merged_with_party`).

---

## Module 5: Live Reporting Suite (Master00, Report00, History00, Monthly & Form No. 35)

- **Extra Data Tables:**
  - `summary_entries` (manual monthly `change_in_pending_vouchers`, `change_in_requirement`, `remarks` per `budget_head_id` + `report_year` + `report_month`).
  - `credit_recoveries` (Range revenue/recoveries: `cash_account_month`, `range_id`, `round_name`, `designation`, `details_of_recovery`, `recovery_officer_name`, `recovery_type`, `recovery_date`, `bank_deposit_date`, `amount`).
  - `merged_scheme_groups` & `merged_scheme_group_items` (merge 2+ schemes under one `display_name` with Create / Extend / Replace / Deactivate).
- **Live Reports (NO `master_all` copy table — query `vouchers` directly):**
  - **Master00:** `LC Sheet`, `Summary`, `ModelWise`, `Unit Register`, `Advice+Range`, `Pending Vouchers`, `Partywise Payment`, `Plotwise Summary`, `Dynamic Query Builder`.
  - **Report00 (Multi-Select Filters):** `Wing-wise Report` (Month selector: `Allotment <= month_end`, `LC <= month_end`, `P_Exp`, `C_Exp`, `Total_Exp`, `LC in Hand`, `Pending Exp`, `Pending LC`, `% Exp of LC`, `% Exp of Allot`, with Scheme/Head/Wing subtotals), `ModelWise 2.0` (+ `Pending Only` toggle), `Scheme+Range`, `Unit Register 2.0` & `Wing-wise Unit Register`.
  - **History00 & RFS Live:** `Circle Allotment History`, `Range Allotment History` (date condition filters: `before`, `after`, `between`, `exact`), `Workwise History`, `Itemwise`, `RNG Budget`, `Car History`, `Dead Stock Data`.
  - **Monthly Reports:** Month + Payment Mode (`IFMS` -> multi-select `ifms_bill_type[]`; `SNA`/`Non-Departmental` -> multi-select `scheme[]`) -> Deduction Reports (Invoice-wise GST, GST Summary with `gst_challan_no`, TDS, Labour Cess, P.Tax), AG Reports (Form 53, Abstract, Reconciliation — `Simple Receipt` only), Pay Slips.
  - **Form No. 35 New & Final Voucher Numbering:**
    - **Rule:** For `IFMS`, Final Voucher Numbers (`voucher_no_final`) MUST be assigned across ALL IFMS vouchers for the month together (block assigning `Simple Receipt` alone).
    - Assign sequential prefixed numbers (`SR 1..N`, `ND 1..N`). Warn if already assigned or renumbered after an Advice deletion.

---

## Module 6: EXACT PDF / Print & Excel Output Formatting Standards (PRIORITY)

**Goal:** Every PDF and Excel report generated by Laravel MUST visually match the original Google Sheets printouts—zero clipped columns, zero broken Gujarati text, exact margins, exact header/footer blocks, and crisp compact typography.

### 6.1 PDF Engine & Gujarati Font Requirement (CRITICAL)
- **DO NOT use `barryvdh/laravel-dompdf` for Gujarati reports** — DomPDF corrupts Gujarati Unicode matras/conjuncts (e.g., `કિસાન શિબિર`, `તિજોરી અધિકારી`).
- **Use `mPDF` (`carlos-meneses/laravel-mpdf` or `mpdf/mpdf` with `autoScriptToLang = true`, `autoLangToFont = true`, and `NotoSansGujarati-Regular.ttf` / `NotoSansGujarati-Bold.ttf`)** OR **Headless Chrome (`spatie/browsershot`)** with `@font-face` loading `Noto Sans Gujarati` + `Arial/Inter`.
- **Excel Exports:** Use `maatwebsite/excel` (`FromView` or `WithStyles` + `WithColumnWidths` + `ShouldAutoSize`) so every Excel download has styled bold headers, borders, Indian number formats (`#,##,##0.00`), frozen header rows, and landscape print setup.

### 6.2 Shared Print CSS Rules (Apply to All PDF Blade Templates)
```css
@page {
    /* Override size & margin per report below */
    footer: page-footer;
}
* { box-sizing: border-box; }
body {
    font-family: 'Noto Sans Gujarati', 'Arial', sans-serif;
    color: #000000;
    margin: 0;
    padding: 0;
    line-height: 1.25;
}
table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed; /* prevents wide text from pushing columns off-page */
}
thead { display: table-header-group; } /* repeats headers on every page */
tfoot { display: table-row-group; }
tr { page-break-inside: avoid; }
th, td {
    border: 0.5pt solid #333333;
    padding: 2pt 3pt;
    word-wrap: break-word;
    overflow-wrap: break-word;
    vertical-align: middle;
}
th {
    background-color: #e8eef5;
    font-weight: bold;
    text-align: center;
}
.num { text-align: right; white-space: nowrap; }
.center { text-align: center; }
.subtotal-row { background-color: #f3f6fa; font-weight: bold; }
.grand-total-row { background-color: #dce6f1; font-weight: bold; border-top: 1.5pt solid #000; }
.no-border, .no-border td { border: none !important; }
```

### 6.3 Report-by-Report Layout Blueprint (Exact Page Size, Margins, Fonts & Structure)

| Report Name | Paper & Orientation | Margins (T / R / B / L) | Title / Header Font | Table Font | Key Layout & Structural Rules |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **1. Office Order PDF (હુકમ)** | **A4 Portrait** | `12mm / 12mm / 14mm / 12mm` | Header: `11pt–12pt Bold`<br>Sub/Outward: `9.5pt` | `9pt–9.5pt` | Top Gujarati office address from `division_settings`/`office_order_settings`; Outward No. & Date row; Subject & Finance Dept. GR; Bill Type + EDP Code-wise breakup; 7-row statutory payment table (`Party Name - As Per Attach list`, `Reserve Bank of India - GST` if separate, `Labour Cess 9528`, `Income Tax 9510`, `P.Tax 9570`, `SD 9600`, `GPF 9531`, `NPS 9534`); Grand Total + `Passed for Payment Rs.` + Amount in Words; Dynamic DCF (1 or 2) & Account Branch (0/1/2) stamps; `પ્રતિ` / `સવિનય રવાના` per `recipient_type`. |
| **2. Form No. 35 New** | **A4 Landscape** (or **Legal Landscape** if >14 cols) | `8mm / 7mm / 10mm / 7mm` | Title: `11pt Bold`<br>Accounting Head: `8.5pt` | `7pt–7.5pt` (**Full Compact**) | Must fit 100% width with zero clipping; Top block shows `Division`, `Month`, `Scheme / Merged Group Name`, and full Accounting Head (`Demand No`, `Major`, `Sub-Major`, `Minor`, `Sub-Head`, `Detailed Head`); Ordered by Head → Scheme → Item → Plantation Year → `voucher_no_final` (`SR`/`ND`); Subtotals per Head/Item + Grand Total; Export BOTH PDF (B&W print-ready default) and `.xlsx`. |
| **3. LC Sheet & Wing-wise Report** | **A4 Landscape** | `8mm / 7mm / 10mm / 7mm` | Title: `11pt Bold`<br>Meta/Month: `8.5pt` | `7.5pt–8pt` | Top KPI summary strip (`Total Allotment`, `P_Exp`, `C_Exp`, `Total_Exp`, `LC in Hand`, `% Exp`); Grouped by `Wing` → `Operating Head` → `Scheme` → `Object Class`; Bold subtotals at Scheme, Head, and Wing levels + Grand Total; Optional inline CSS horizontal progress bar (`% Exp of LC` / `% Exp of Allot`). |
| **4. Unit Register 2.0 / Advice+Range** | **Legal Landscape** (or **A4 Landscape** compact) | `6mm / 6mm / 8mm / 6mm` | Title: `10pt Bold` | `6.5pt–7pt` | Wide matrix (`Budget Code + Model` × `14 Ranges` + `Total`); Fix narrow column widths (`5.5%` per Range, `16%` for Model/Scheme); Repeat `<thead>` on every page; Zebra striping for readability. |
| **5. ModelWise 2.0 / Scheme+Range / RNG Budget** | **A4 Landscape** | `8mm / 8mm / 10mm / 8mm` | Title: `11pt Bold` | `7.5pt–8pt` | Show active filter summary in subtitle (e.g., `Range: All | Scheme: 17-CFP NT`); Right-align all currency/target columns; Bold Grand Total footer. |
| **6. Treasury Payment & Range-wise Payment Report** | **A4 Landscape** | `10mm / 8mm / 12mm / 8mm` | Title: `11pt Bold` | `8pt–8.5pt` | Columns: `Sr`, `Range`, `Advice No`, `Bill No`, `Party Name`, `PAN`, `Bank Name`, `IFSC`, `Account No` (string), `Payable Total`, `Deductions`, `Net Amount`; Include GST Challan party row when applicable; Signature block at bottom right (`dcf_stamp_text`). |
| **7. Monthly Deduction Reports (GST, TDS, Labour Cess, P.Tax)** | **A4 Landscape** + **`.xlsx`** | `8mm / 8mm / 10mm / 8mm` | Title: `11pt Bold` | `8pt` | Filename format: `{Type}_{PaymentMode_or_BillTypes}_{Month}_{FY}.pdf/.xlsx` (e.g. `GST_SimpleReceipt_Contingency_May_2026-27.xlsx`); Include `gst_challan_no` column for IFMS; Invoice-wise GST lists one row per bill; Skip 0-amount deduction types with UI notice. |
| **8. Bank Schedules (SBI / Gramin / D.D. / NEFT)** | **A4 Landscape** + **`.xlsx`** | `10mm / 10mm / 12mm / 10mm` | Title: `11pt Bold` | `8.5pt–9pt` | Separate schedule per bank group (`SBI`, `Gramin Bank`, `D.D.`, `NEFT`); Header shows `Remitter Account No`, `Cheque No`, `Advice No`; Footer prints `accountant_name`, `accountant_mobile`, and `dcf_stamp_text`. |
| **9. RFS Voucher Printout, Work Order, Abstract & Car History** | **A4 Portrait** (Voucher/Work Order)<br>**A4 Landscape** (Abstract/Cash Account) | `10mm / 10mm / 12mm / 10mm` | Title: `11pt Bold` | `8.5pt–9pt` | Voucher Printout MUST include the **Accounting Head Stamp box (`સિક્કો`)** populated from `budget_heads` (`Demand`, `Major`, `Sub-Major`, `Minor`, `Sub`, `Detailed`), itemized `voucher_items` table, tax/deduction breakup, Net Amount in words, and RFO/ACF/DCF signature lines. |

---

## 7. Action Request for Claude (Start Here)

Please begin by:
1. Auditing my current Laravel project structure (`database/migrations`, `app/Models`, `app/Http/Controllers`, `resources/views`, and `composer.json` PDF/Excel packages).
2. Telling me which PDF library is currently installed and whether Gujarati Unicode rendering is properly configured.
3. Giving me a prioritized **Refinement Checklist** of the exact bugs/gaps you find across Modules 1–6 before making edits.
