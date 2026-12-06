# Gujarat Forest Finance System (DFS + RFS 2026-27) — Complete 9-Prompt Specification (`DFS_RFS_SPEC.md`)

**Target Stack:** Laravel (PHP 8.x) + MySQL (`utf8mb4_unicode_ci`) + Blade / mPDF (or Browsershot) / Maatwebsite Excel  
**Source Material:** All 22 DFS (26-27) videos, 8 RFS (25-26) videos, legacy DFS/Generator videos, and `SF Sabarkantha 26-27` Google Sheets workbooks (`Master Data`, `Master00`, `History00`, `Division RFS`, and Range RFS files).

> **How to Use This File:**  
> Save this file in your Laravel repository (e.g., `docs/DFS_RFS_SPEC.md`). Feed **Prompts #1 through #9** sequentially to Claude (or ask Claude to audit your existing Laravel codebase against each prompt one by one using additive migrations without losing live data).

---

## Prompt #1 — Module 1A: Core Schema, Ranges, Budget Allotment & RBAC (Videos 1–2, Legacy Video 4)

```markdown
You are refining my Laravel (PHP + MySQL) Forest Finance System (DFS - Division Finance System, SF Sabarkantha, FY 2026-27) migrated from Google Sheets.

### Task: Build / Audit Module 1A (Core Master Architecture, RBAC & Budget Allotment)

1. **Database Configuration:**
   - Ensure all migrations use `utf8mb4` / `utf8mb4_unicode_ci` because `item` and `model` fields contain Gujarati Unicode text.
   - Use `DECIMAL(15, 2)` for all currency/amount columns and `DECIMAL(12, 3)` for physical targets (`target`, `phys_target`) to avoid floating-point rounding errors.

2. **RBAC & Financial Year Scoping (Video 1):**
   - Implement Role-Based Access Control (`users.role` or Spatie Permission) with these roles:
     - `division_admin` (DCF / Division Office): Full access to Master Data, Master00, Allotments, Reports, and all 14 Ranges.
     - `acf` (Assistant Conservator of Forests): Access to assigned Ranges for voucher verification/approval (`approved_by_acf`).
     - `range_user` (RFO / Range Clerk): Scoped strictly to their assigned `range_id` for voucher entry, range budget viewing, and range-level party registration.
   - Add `range_id` (nullable FK -> `ranges.id`) to `users` (and `acf_user_id` on `ranges` or an `acf_ranges` pivot table).
   - Store `active_financial_year_id` in session with a navbar selector (defaulting to `2026-27`) and apply it consistently across all Dashboard, Master, and Voucher queries.

3. **Create / Update these 4 Core Tables (Migrations + Eloquent Models):**

   **A. `financial_years`**
   - `id`, `code` (string, unique, e.g. `2026-27`), `is_active` (boolean), `timestamps`

   **B. `ranges` (Seed all 14 units for SF Sabarkantha)**
   - `id`, `range_code` (string, e.g. `00`..`13`), `name` (string, unique), `is_division_office` (boolean, default false), `acf_user_id` (nullable FK -> `users.id`), `sort_order` (integer), `timestamps`
   - Seed in exact order:
     1. `Division` (`is_division_office = true`)
     2. `Himatnagar`
     3. `Idar`
     4. `Vadali`
     5. `Prantij`
     6. `Talod`
     7. `Khedbrahma`
     8. `Vijaynagar`
     9. `Modasa`
     10. `Dhansura`
     11. `Bayad`
     12. `Malpur`
     13. `Meghraj`
     14. `Bhiloda`

   **C. `budget_heads` (Maps to `Budget Allotment` master rows)**
   - `id`, `financial_year_id` (FK -> `financial_years.id`)
   - `budget_code` (string, e.g. `A2`, `A3`, `C26`, `V55` — unique per `financial_year_id`)
   - `operating_head` (string, e.g. `2406/26 Revenue`, `4406/26 Capital`)
   - `scheme` (string, e.g. `02- Divisional`, `17- Gujarat Community Forestry Scheme NT`)
   - `object_class` (string, e.g. `Class-1` .. `Class-6`)
   - `object_code` (string, e.g. `200`, `1300`, `2700`, `3800`, `5300`)
   - `description` (string, e.g. `200- Wages`, `2700- Minor works`)
   - `item` (text/string)
   - `model` (text/string — supports Gujarati)
   - `scheme_year` (string, e.g. `2026-27`, `2025-26`, `2024-25`, `2023-24`)
   - `rate` (decimal 15,2, nullable)
   - `circle_target` (decimal 12,3, default 0)
   - `circle_allotment` (decimal 15,2, default 0)
   - `adjusted_allotment` (decimal 15,2, default 0)
   - `salary_or_lc` (enum/string: `LC`, `Salary`)
   - `payment_mode` (string, e.g. `IFMS`, `PFMS`, `SNA`, `Non-Departmental`)
   - `division_type` (string, e.g. `All`, `SF`)
   - `wing` (string, e.g. `FM`, `D & M`, `Research`, `CFP`, `Manarega`, `W.L.`)
   - `scheme_type` (string, e.g. `Non Tribal`, `Tribal`, `Other`)
   - `actual_ifms_bill_type` (string, e.g. `Contingency`, `Simple Receipt`)
   - `edp_code` (string, e.g. `0201`, `1301`, `2701`, `3801`, `5301`)
   - **Form No. 35 & Voucher Stamp (`સિક્કો`) Accounting Head Columns (all nullable):**
     `demand_no`, `sector`, `sub_sector`, `major_head`, `sub_major_head`, `minor_head`, `sub_head`, `detailed_head`
   - `timestamps`

   **D. `range_allotments` (Replaces the 14 repeated range column groups)**
   - `id`, `budget_head_id` (FK -> `budget_heads.id`, cascadeOnDelete), `range_id` (FK -> `ranges.id`), `phys_target` (decimal 12,3, default 0), `allotment_amount` (decimal 15,2, default 0), `timestamps`
   - Unique constraint on `['budget_head_id', 'range_id']`

4. **Business Rules & Computed Accessors (Do NOT hardcode in DB columns):**
   - `pending_target_at_division = circle_target - SUM(range_allotments.phys_target)`
   - `pending_allotment_at_division = adjusted_allotment - SUM(range_allotments.allotment_amount)`
   - Validation Rule: Total `range_allotments.allotment_amount` for a `budget_head_id` MUST NOT exceed `adjusted_allotment`.
   - Validation Rule: Total `adjusted_allotment` across all budget heads reconciles with total `circle_allotment`.

5. **Deliverables:**
   - Audit my existing Laravel migrations/models against this schema and show a diff of what is missing or mismatched.
   - Generate additive migrations, Eloquent models with relationships, and a `RangeSeeder` for the 14 SF Sabarkantha units.
   - Create an Excel/CSV import command (`php artisan dfs:import-budget`) that reads the `Budget Allotment` sheet from `Master Data SF Sabarkantha 26-27 DFS.xlsx` and populates `budget_heads` and `range_allotments`.
```

---

## Prompt #2 — Module 1B: Master Data Menu, LC Entries, Allotment Adjustments & Lookups (Video 2)

```markdown
### Task: Extend Module 1 with Master Data Navigation, LC Entries, Allotment Adjustments, and Centralized Lookups

Based on the DFS Master Data architecture, add/audit the following tables, models, and sidebar navigation structure in my Laravel + MySQL app:

1. **Division Sidebar / Dashboard Menu ("Master Data"):**
   Group under a `Master Data` menu (visible to `division_admin`, read-only lookups for `range_user`):
   - **Budget & Funds:** Budget Allotment, Allotment Adjustments, L.C. Entry, L.C. Summary
   - **Rate Masters:** SOR, Tender, Bhav Patrak, Estimate
   - **Registries:** Party Master (`PartyCode`), Range Party Requests (`Party Registration By Range`), Party Additional Limits, Daily Wagers (`D.Wager Registration`), SF Beneficiaries
   - **System Lookups:** Dropdowns (Places/Plots, Banks, Vehicles, Districts/Talukas, Rounds/Beats), Cancelled Cheques

2. **Add `lc_entries` Table (Letter of Credit):**
   - `id`, `financial_year_id` (FK -> `financial_years.id`), `scheme` (string, indexed), `object_class` (string, indexed — e.g. `Class-1` .. `Class-6`), `lc_order_no` (string, nullable), `lc_date` (date), `amount` (decimal 15,2), `remarks` (text, nullable), `created_by` (FK -> `users.id`), `timestamps`
   - *Rule:* The `L.C. Summary` view must dynamically aggregate `SUM(amount)` grouped by `scheme` and `object_class` for the active `financial_year_id`.

3. **Add `allotment_adjustments` Table (Re-appropriation between Budget Heads):**
   - `id`, `financial_year_id` (FK -> `financial_years.id`), `from_budget_head_id` (FK -> `budget_heads.id`), `to_budget_head_id` (FK -> `budget_heads.id`), `amount` (decimal 15,2), `adjustment_date` (date), `order_no` (string, nullable), `remarks` (text, nullable), `created_by` (FK -> `users.id`), `timestamps`
   - *Transaction Rule:* Wrap every adjustment in `DB::transaction()`:
     - Validate that `from_budget_head` has sufficient `pending_allotment_at_division >= amount`.
     - Decrement `from_budget_head.adjusted_allotment` by `amount` and increment `to_budget_head.adjusted_allotment` by `amount`.
     - Total `adjusted_allotment` across the Division remains equal to total `circle_allotment`.

4. **Add `dropdown_options` Table (Replaces `DropDown` sheet):**
   - `id`, `category` (string, indexed — e.g. `bank`, `round`, `beat`, `place`, `vehicle`, `district`, `taluka`, `ifms_bill_type`), `parent_id` (nullable self-FK for dependent dropdowns), `range_id` (nullable FK -> `ranges.id`), `value` (string), `meta` (json, nullable), `is_active` (boolean, default true), `timestamps`.

5. **Deliverables:**
   - Generate migrations, Eloquent models, and an `AllotmentAdjustmentService` with atomic `DB::transaction()` validation.
   - Audit my existing Laravel routes/views to ensure `Master00` and `L.C.` summaries compute live from MySQL without requiring manual sync/refresh scripts.
```

---

## Prompt #3 — Module 1C: Master00 Tables & Live Reporting Architecture (Video 3)

```markdown
### Task: Build Module 1C (Master00 Data Tables & Reporting Service Skeleton)

Based on Video 3 (Master00 Overview) and `Master00 SF Sabarkantha 26-27 DFS.xlsx`, add/audit the following in my Laravel + MySQL DFS application:

1. **Create `summary_entries` Table (Manual Monthly Requirement Overrides):**
   - `id`, `financial_year_id` (FK -> `financial_years.id`), `budget_head_id` (FK -> `budget_heads.id`), `report_year` (integer, e.g. 2026), `report_month` (tinyInteger 1–12), `change_in_pending_vouchers` (decimal 15,2, default 0), `change_in_requirement` (decimal 15,2, default 0), `remarks` (text, nullable), `created_by` (FK -> `users.id`), `timestamps`
   - Unique constraint on `['financial_year_id', 'budget_head_id', 'report_year', 'report_month']`.

2. **Create `credit_recoveries` Table (Maps to `Credit data` tab — Range Revenue/Recoveries):**
   - `id`, `financial_year_id` (FK -> `financial_years.id`), `cash_account_month` (string, e.g. `2026-08`), `range_id` (FK -> `ranges.id`), `round_name` (string, nullable), `designation` (string, e.g. `Forester`, `Guard`), `details_of_recovery` (text — Gujarati UTF-8), `recovery_officer_designation` (string, nullable), `recovery_officer_name` (string, nullable), `recovery_type` (string, e.g. `લોક ફાળાની રકમ`, `મોબાઈલ ફી`, `રેટ ઓફ ફોરેસ્ટ સેલ`), `recovery_date` (date), `bank_deposit_date` (date, nullable), `amount` (decimal 15,2, default 0), `timestamps`

3. **Create a `MasterReportController` and `MasterReportService` with routes & Blade/PDF views for the 9 live Master00 reports:**
   - `/reports/lc-sheet` — Grouped by `scheme` + `object_class` (`Allotment`, `P_Exp`, `C_Exp`, `Total_Exp`, `Pending at RNG`, `Pending at Divi`, `Pending at Treasury`, `Pending Planning`, `LC_Issued`, `LC in Hand`, `Pending LC`).
   - `/reports/summary` — Monthly summary combining `budget_heads`, `vouchers`, and `summary_entries`.
   - `/reports/model-wise` — Filterable by `model`, `range_id`, and `target_percent`.
   - `/reports/unit-register` — Matrix of `budget_heads` (rows) × `14 ranges` (columns) for a selected month range.
   - `/reports/advice-range` — Matrix of `ranges` × `advice_no` with cumulative totals.
   - `/reports/pending-vouchers` — Filterable by `range_id`, `entry_type`, `scheme`, and `received_at_division` status.
   - `/reports/partywise` — Filterable by `party_id`, `range_id`, `advice_no`.
   - `/reports/plotwise` — Filterable by `place` / plot.
   - `/reports/query-builder` — Dynamic filter + column selector + sortable table with CSV/PDF print export.

4. **Important Architecture Rule:**
   - Do NOT create a redundant `master_all` copy table. All 9 reports must query the single `vouchers` table joined with `budget_heads`, `range_allotments`, and `lc_entries`, scoped by `active_financial_year_id`.
   - Every report view must include a **PDF Print** button using `mPDF` or `Browsershot` (with `Noto Sans Gujarati` font).
```

---

## Prompt #4 — Module 3A: Circle/Range Allotments (with History) & Division Party Registration (Videos 4–6)

```markdown
### Task: Implement Circle/Range Allotments (with History) & Division Party Registration

Build / refine the following two modules in my Laravel + MySQL DFS application:

#### PART A: Allotment from Circle & Allotment to Range (Videos 4 & 5)
1. **Create History Tables:**
   - `circle_allotment_histories`:
     `id`, `financial_year_id` (FK), `budget_head_id` (FK), `allotment_date` (date), `target_delta` (decimal 12,3, default 0 — allows negative), `amount_delta` (decimal 15,2 — allows negative), `order_no` (string, nullable), `remarks` (text, nullable), `created_by` (FK -> `users.id`), `timestamps`.
   - `range_allotment_histories`:
     `id`, `financial_year_id` (FK), `budget_head_id` (FK), `range_id` (FK -> `ranges.id`), `allotment_date` (date), `target_delta` (decimal 12,3, default 0 — allows negative), `amount_delta` (decimal 15,2 — allows negative), `order_no` (string, nullable), `remarks` (text, nullable), `created_by` (FK -> `users.id`), `timestamps`.

2. **AllotmentService (Atomic `DB::transaction()`):**
   - **Allotment from Circle:**
     - Inserts into `circle_allotment_histories`.
     - Increments (or decrements) `budget_heads.circle_target`, `budget_heads.circle_allotment`, and `budget_heads.adjusted_allotment`.
     - Guard: If `amount_delta < 0`, ensure new `adjusted_allotment >= SUM(range_allotments.allotment_amount)` for that budget head.
   - **Allotment to Range:**
     - Inserts into `range_allotment_histories`.
     - Upserts `range_allotments` (`phys_target += target_delta`, `allotment_amount += amount_delta`).
     - Guard 1: If `amount_delta > 0`, ensure `amount_delta <= pending_allotment_at_division`.
     - Guard 2: If `target_delta > 0` and `circle_target > 0`, ensure `target_delta <= pending_target_at_division`.
     - Guard 3: If `amount_delta < 0`, ensure new `range_allotment.allotment_amount >= total_voucher_data_entered` for that `(budget_head_id, range_id)`.

#### PART B: Party Registration by Division (Video 6)
1. **Create `parties` Table:**
   - `id`, `financial_year_id` (FK), `sr_no` (integer, unique per FY)
   - **Tender & Code:** `tender_type` (enum: `SOR`, `Tender`, `Bhav Patrak`, `Estimate`), `tender_mode` (enum: `Offline`, `n-Procure`, `GEM`), `tender_no` (string), `tender_code` (string, indexed), `party_code` (string, unique per FY), `tender_opening_date` (date)
   - **Scope:** `range_id` (nullable FK -> `ranges.id`; null = `AllRanges`), `round_name` (string, default `AllRounds`), `small_description` (string)
   - **Vendor & Bank:** `party_name` (string), `pan_no` (string 10), `gst_no` (string 15, nullable), `account_no` (VARCHAR 30 — preserves leading zeros), `bank_name` (string), `ifsc_code` (string 11), `branch_name` (string)
   - **Rates & Taxes (%):** `approved_percent` (decimal 6,2, default 100), `sgst_percent` (decimal 5,2, default 0), `cgst_percent` (decimal 5,2, default 0), `labour_cess_percent` (decimal 5,2, default 0)
   - **Deductions (%):** `deduction_sgst_percent` (decimal 5,2, default 0), `deduction_cgst_percent` (decimal 5,2, default 0), `deduction_labour_cess_percent` (decimal 5,2, default 0), `tds_percent` (decimal 5,2, default 0), `deposit_deduction_percent` (decimal 5,2, default 0)
   - **Approval & KYC:** `approval_no`, `approval_date`, `aadhaar_no` (12), `mobile_no` (10), `email`, `address`
   - **Validity, Fees, EMD & Security Deposit (all nullable):**
     `tender_validity_upto`, `tender_fee_mode`, `tender_fee_no`, `tender_fee_date`, `tender_fee_amount`,
     `emd_mode`, `emd_no`, `emd_date`, `emd_amount`, `emd_refund_date`,
     `sd_mode`, `sd_no`, `sd_date`, `sd_amount`, `sd_received_date`, `sd_submitted_to_remittance`, `sd_remittance_challan_no`, `sd_remittance_date`, `sd_given_to_party_date`
   - **Meta:** `doc_link` (text, nullable), `status` (enum: `Active`, `Inactive`, default `Active`), `timestamps`.

2. **Auto-Code Generation & Validation (`StorePartyRequest` / `UpdatePartyRequest`):**
   - Generate `tender_code` = `{first letter of tender_type}{first letter of tender_mode (O/N/G)}{tender_no}` (e.g., `SO6_23-24`).
   - Generate `party_code` = `{tender_code}/{sr_no}`.
   - PAN regex: `/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/`.
   - Conditional GSTIN: `required_if` either `deduction_sgst_percent > 0` or `deduction_cgst_percent > 0`, matching 15-char Indian GSTIN regex.
   - Mobile: `digits:10` (nullable). Aadhaar: `digits:12` (nullable).

3. **UI Workflows (New, Copy, Edit) & Downstream Voucher Cascade:**
   - **Copy Entry button:** Pre-fill Create form from an existing `sr_no` while generating a new `sr_no`.
   - **Edit Entry mode:** Yellow highlight banner; lock `tender_type`, `tender_mode`, `tender_no`, `tender_code`, and `party_code`.
   - **Range Scoping:** Ranges only see `Active` parties where `range_id IS NULL` (`AllRanges`) OR `range_id = user.range_id`.
   - **Cascade Guard:** If any financial `%` changes on update, flag all un-advised vouchers (`advice_no IS NULL`) for that `party_id` with `needs_recalculation = true` and block Advice processing until re-saved. Do NOT modify any voucher that already has an `advice_no`.
```

---

## Prompt #5 — Module 2: Rate Masters, Registries, Lookups & Circle History Report (Videos 7–14)

```markdown
### Task: Implement Module 2 (Rate Masters, Daily Wagers, Places, Banks, Vehicles, Districts/Talukas & Circle History Filters)

Add/audit the following normalized tables, models, validation rules, and reports in my Laravel + MySQL DFS application:

1. **Rate Masters (`rate_items` & `rate_item_revisions` — Replaces `SOR`, `Tender`, `Bhav Patrak`, `Estimate` sheets):**
   - `rate_items`:
     `id`, `financial_year_id` (FK), `rate_type` (enum: `SOR`, `Tender`, `Bhav Patrak`, `Estimate`), `tender_code` (string, indexed), `range_id` (nullable FK -> `ranges.id`; null = `AllRanges`), `sr_no` (integer), `disc_code` (string, unique per FY — `{tender_code}/{sr_no}`), `place_and_item_name` (string, nullable — `Estimate`), `particular` (text — Gujarati UTF-8), `unit` (string), `rate` (decimal 15,4), `quantity` (decimal 12,3, nullable — `Estimate`), `amount` (decimal 15,2, nullable — `rate * quantity`), `approval_no_date` (string, nullable), `remarks` (text, nullable), `is_locked` (boolean, default false), `timestamps`.
   - `rate_item_revisions` (for SOR date-based rate changes):
     `id`, `rate_item_id` (FK -> `rate_items.id`, cascadeOnDelete), `effective_date` (date), `rate` (decimal 15,4), `timestamps`. Unique on `['rate_item_id', 'effective_date']`.
   - **Business Rules:**
     - **Immutability Guard:** Once referenced by any voucher, prevent editing `particular`, `unit`, or historical rates; add new SOR rates as new `rate_item_revisions` rows.
     - **Rate Lookup Helper:** `RateItem::getRateForDate($workOrderDate)` returns the latest `rate_item_revisions.rate` where `effective_date <= $workOrderDate` (fallback `rate_items.rate`).
     - **Range Scoping:** Ranges only see `rate_items` where `range_id IS NULL` (`AllRanges`) OR `range_id = auth()->user()->range_id`.

2. **Daily Wagers (`daily_wagers` — Video 8):**
   - `id`, `dw_code` (string, unique — e.g. `DW1/1`), `range_id` (FK), `name`, `years_of_service`, `pan_no` (10), `account_no` (VARCHAR 30), `bank_name`, `ifsc_code` (11), `branch_name`, `cpf_no`, `gpf_no`, `cpf_percent` (decimal 5,2, default 0), `is_active` (boolean, default true), `timestamps`.

3. **Plots / Places (`places` — Video 10):**
   - `id`, `range_id` (FK), `round_name` (allow `'-'`), `beat_name` (allow `'-'`), `place_name` (unique per Division), `area_ha` (decimal 10,3, nullable), `plantation_year` (string, nullable), `timestamps`.

4. **Banks (`banks` — Video 11):**
   - `id`, `bank_name` (unique), `cheque_issue_to` (default `"THE MANAGER " . strtoupper($bank_name)`), `is_special_mode` (boolean — seed `Party Cheque` and `D.D.` with `true`), `timestamps`.
   - *Party Form Rule:* When `Party Cheque` or `D.D.` is chosen, `account_no`, `ifsc_code`, and `branch_name` are not required.

5. **Vehicles (`vehicles` — Video 12):**
   - `id`, `range_id` (FK), `vehicle_model_name`, `vehicle_no` (unique — strict regex `/^[A-Z]{2}-[0-9]{2}-[A-Z]{1,2}-[0-9]{4}$/`, no spaces), `holding_officer`, `is_active`, `timestamps`.
   - Add **Car History Report** (`/reports/car-history`) filterable by `vehicle_id`, `from_date`, and `to_date` (on `bill_date`), with PDF Print.

6. **Districts & Talukas (`districts`, `talukas` — Video 13):**
   - `districts`: `id`, `name` (unique), `district_code` (unique — DBT), `timestamps`.
   - `talukas`: `id`, `district_id` (FK), `name`, `taluka_code` (unique — DBT), `timestamps`.
   - Selecting `taluka_id` in Beneficiary Registration auto-fills `district_id`.

7. **Circle Allotment History Report (`/reports/circle-allotment-history` — Video 14):**
   - Multi-select filters: `payment_mode`, `scheme[]`, `object_class[]`, `item[]`, `budget_code[]`, `model[]`.
   - Date condition filters on `allotment_date` (and `created_at`): `exact`, `before`, `after`, `between`.
   - Grouped subtotals + Grand Total for `target_delta` and `amount_delta`, "Clear All Filters", PDF/CSV export.
```

---

## Prompt #6 — Module 4: Vouchers, 26-27 Treasury Process Bill & Office Order Settings (Videos 18, 19, 22)

```markdown
### Task: Implement Module 4 (Vouchers, 26-27 IFMS/Treasury Process Bill & Office Order Settings)

Based on `Division SFS 26-27 RFS.xlsx` and Videos 18, 19, and 22, build/audit my Voucher & Bill Processing module in Laravel + MySQL:

1. **Core `vouchers` Table (Unified across all 14 Ranges):**
   - `id`, `financial_year_id` (FK), `range_id` (FK), `sr_no` (integer), `unique_code` (string, unique)
   - **Classification:** `entry_type`, `budget_head_id` (FK), `party_id` (nullable FK), `vehicle_id` (nullable FK), `tender_code`, `entry_month`, `docket_no`, `round_name`, `beat_name`, `place_name`, `area_ha` (decimal 10,3), `description` (text), `bill_no`, `bill_date` (date), `register_name`, `register_page_no`, `item_details` (json/text), `remarks_by_rfo` (text)
   - **Gross & Taxes (all decimal 15,2):** `sub_total`, `approved_percent` (decimal 6,2), `amount_as_per_approved_rate`, `sgst`, `cgst`, `igst`, `labour_cess`, `adjustment_amount`, `payable_total_amount`
   - **Deductions (all decimal 15,2):** `deduction_sgst`, `deduction_cgst`, `deduction_igst`, `gpf`, `cpf`, `p_tax`, `group_insurance`, `deposit_deduction`, `tds`, `deduction_labour_cess`, `other_deductions`, `total_deduction`, `net_amount`
   - **Division & Approval:** `received_at_division` (timestamp, nullable), `approved_by_acf` (timestamp, nullable), `rejected_reason`, `rejection_date`, `remark_by_division`, `needs_recalculation` (boolean, default false)
   - **26-27 Advice & Treasury Tracking:**
     `advice_no` (integer, nullable, indexed), `advice_date` (date, nullable), `ifms_bill_type` (enum: `Simple Receipt`, `Contingency`, `Non-Departmental`, `SNA`), `bill_register_no`, `bill_order_outward_no`, `gst_challan_no`, `treasury_status` (enum: `Pending`, `Query`, `Approved`, nullable), `treasury_voucher_no`, `treasury_approval_date` (date), `treasury_approval_month`, `epayment_code`, `utr_no`, `treasury_return_date` (date), `reason_of_return`, `voucher_no_final`, `timestamps`.

2. **CRITICAL 26-27 Accounting Rule (Fix Expenditure Mismatches):**
   - **Data Entered Till Now** = `SUM(payable_total_amount)` of all non-rejected vouchers.
   - **Pending at Range** = `received_at_division IS NULL AND advice_no IS NULL`.
   - **Pending at Division** = `received_at_division IS NOT NULL AND advice_no IS NULL`.
   - **Pending at Treasury** = `advice_no IS NOT NULL AND (treasury_status IS NULL OR treasury_status IN ('Pending', 'Query'))`.
   - **Expenditure Booked** = **ONLY** vouchers where `treasury_status = 'Approved'` (`treasury_voucher_no IS NOT NULL`). Generating an Advice does NOT book expenditure.

3. **Process Bill Workflow (4 Steps):**
   - **Step 1 — Load & Verify (`Process Bill Part-1`):**
     - Filter pending vouchers by `Simple Receipt`, `Contingency`, `Non-Departmental/SNA`, or `IFMS (Simple Receipt + Contingency)`.
     - Block any voucher with `needs_recalculation = true`.
     - Group selected vouchers by `Scheme + Object Class` into auto-numbered Advices (`advice_no`).
     - **LC Guard:** Compare `LC in Hand` vs `Selected Total` per `Scheme + Object Class`; highlight red and block if `Selected > LC in Hand`.
     - Require `bill_register_no` and `bill_order_outward_no` per Advice; display `edp_code`-wise totals.
     - On submit: assign `advice_no`, `advice_date`, `bill_register_no`, `bill_order_outward_no`, set `treasury_status = 'Pending'`, and offer Deduction Reports (Invoice-wise GST, GST Summary, TDS, Labour Cess, P.Tax — skip 0-amount deductions with a notice).
   - **Step 2 — Update GST Challan No.:** Select Advice/Bill No. (only Advices with GST > 0) and save `gst_challan_no` across all vouchers in that Advice.
   - **Step 3 — Download Bill Report Pack:** (a) GST Report only, (b) Deduction Reports, (c) Full Pack: **Office Order PDF**, **Treasury Payment Report**, **Range-wise Treasury Payment Report**, and **Detail Posting Report**.
   - **Step 4 — Add Treasury Details & Delete Advice:**
     - **Query:** Set `treasury_status = 'Query'`, save `treasury_return_date` and `reason_of_return`.
     - **Approved:** Set `treasury_status = 'Approved'`, save `treasury_voucher_no`, `treasury_approval_date`, `treasury_approval_month`, `epayment_code`, `utr_no` (preserve existing `gst_challan_no`).
     - **Delete Advice:** Nullify all advice, bill register, outward, GST challan, and treasury fields without deleting the vouchers.

4. **Office Order Settings (`office_order_settings` table & PDF Template — Video 22):**
   - Fields: `office_order_header` (Gujarati address), `recipient_type` (`account_branch` vs `treasury_officer`), `dcf_stamp_count` (1 or 2), `account_branch_sign_count` (0, 1, or 2), `gst_challan_display` (`separate` vs `merged_with_party`).
   - Office Order PDF 7-row statutory table: `Party Name - As Per Attach list` (includes GST if `merged_with_party`, else separate `Reserve Bank of India - GST` row), `Labour Cess (9528)`, `Income Tax (9510)`, `Professional Tax (9570)`, `Security Deposit (9600)`, `GPF Class-IV (9531)`, `NPS (9534)` + Grand Total, `Passed for Payment Rs.`, Amount in Words, dynamic DCF/Account Branch stamps, and `પ્રતિ` / `સવિનય રવાના`.
```

---

## Prompt #7 — Module 5: Report00, Range History, Monthly Reports & Form No. 35 New (Videos 15–17, 20–21)

```markdown
### Task: Implement Module 5 (Range Allotment History, Report00 Suite, Monthly Reports & Form No. 35 New)

Add/audit the following reporting modules in my Laravel + MySQL DFS application:

1. **Range Allotment History (`/reports/range-allotment-history` — Video 15):**
   - Multi-select filters: `payment_mode`, `range_id[]`, `scheme[]`, `budget_code[]`, `model[]`, plus date condition filters (`before`, `after`, `between`, `exact`) on `allotment_date` and `created_at`.
   - Range-wise subtotals and Grand Total for `target_delta` and `amount_delta`.

2. **Report00 Live Suite (Videos 16 & 17):**
   - **Wing-wise Report (`/reports/wing-wise`):** Month selector + multi-select `wing[]`, `operating_head[]`, `scheme[]`, `object_class[]`.
     - Columns: `Allotment up to Month` (`allotment_date <= month_end`), `LC Issued up to Month` (`lc_date <= month_end`), `Exp up to Last Month`, `Exp During Month`, `Total Exp`, `LC in Hand`, `Pending Exp`, `Pending LC`, `% Exp of LC`, `% Exp of Allotment`, with Scheme, Operating Head, and Wing subtotals + Grand Total.
   - **ModelWise 2.0 (`/reports/model-wise-2`):** Multi-select `scheme[]`, `model[]`, `range_id[]`, and a `Pending Only` toggle.
   - **Scheme + Range (`/reports/scheme-range`):** Compact summary grouped by `Scheme` and `Range` with Scheme subtotals.
   - **Unit Register 2.0 & Wing-wise Unit Register (`/reports/unit-register-2`):** Budget Code × 14 Ranges matrix with multi-select filters.

3. **Monthly Reports (`/reports/monthly` — Video 20):**
   - Month selector + `Payment Mode` (`IFMS` -> multi-select `ifms_bill_type[]`; `SNA`/`Non-Departmental` -> multi-select `scheme[]`).
   - Generate Deduction Reports (Invoice-wise GST, GST Summary with `gst_challan_no`, TDS, Labour Cess, P.Tax), AG Office Reports (Form 53, Abstract, Reconciliation — `Simple Receipt` only), and Pay Slips.

4. **Scheme Merge Groups & Form No. 35 New (`/reports/form-35` — Video 21):**
   - **`merged_scheme_groups` & `merged_scheme_group_items`:** Merge 2+ schemes under one `display_name` with Create / Extend / Replace / Deactivate.
   - **Assign Final Voucher Numbers (`voucher_no_final`):**
     - For `IFMS`, Final Voucher Numbers MUST be assigned across ALL IFMS vouchers for the month together (block assigning `Simple Receipt` alone).
     - Sequential prefixed codes (`SR 1..N`, `ND 1..N`). Warn if already assigned or renumbered after an Advice deletion.
   - **Form No. 35 Export:** Export both **PDF (Full Compact fit-to-width landscape)** and **Excel (.xlsx)**, ordered by Head → Scheme → Item → Plantation Year → Final Voucher No.
```

---

## Prompt #8 — Module 6: Range Finance System (RFS) Portal, Voucher Entry & Live History (RFS Videos 1–8)

```markdown
### Task: Implement Module 6 (Range Finance System - RFS Portal, Voucher Entry Forms, D.Wager Salary & Live Workwise/Itemwise Reports)

Build/refine the Range-level portal (`range_user` role, strictly scoped to `auth()->user()->range_id` and `active_financial_year_id`):

1. **Create `voucher_items` Child Table (Eliminates manual "Update Itemwise" script):**
   - `id`, `voucher_id` (FK -> `vouchers.id`, cascadeOnDelete), `rate_item_id` (nullable FK), `disc_code`, `work_description` (Gujarati UTF-8), `work_order_no`, `work_order_date`, `work_start_date`, `work_end_date`, `no_of_unit` (decimal 14,5), `unit`, `rate` (decimal 15,4), `amount` (decimal 15,2), `timestamps`.

2. **Create `range_parties` Table (Maps to `Party Reg. by Range` for `Free Entry`):**
   - `id`, `range_id` (FK), `financial_year_id` (FK), `small_description`, `party_name`, `pan_no`, `gst_no`, `account_no` (VARCHAR 30), `bank_name`, `ifsc_code`, `branch_name`, `deduction_gst_percent`, `tds_percent`, `timestamps`.

3. **Voucher Entry Forms (6 Entry Types: `Tender Entry`, `Free Entry`, `D.Wagers Entry`, `WL Beneficiary Entry`, `SF Beneficiary Entry`, `B.T. Bill Entry`):**
   - **Cascading & Auto-Fill:** `Budget Code` -> auto-fills Scheme/Class/Model/Remaining Allotment; `Round -> Beat -> Place` -> auto-fills Area; `Tender Code -> Party Code` -> auto-fills Bank/PAN/GST/Tax %/Remaining Party Limit; `disc_code + work_order_date` -> auto-fetches effective SOR rate from `rate_item_revisions`.
   - **Validations:** `work_start_date >= work_order_date`, `work_end_date >= work_start_date`, no duplicate `disc_code` in one voucher, `payable_total_amount <= remaining_range_allotment` and `<= remaining_party_limit`.
   - **Exact Auto-Calculation:**
     - `sub_total = SUM(voucher_items.amount)`
     - `amount_as_per_approved_rate = sub_total * (approved_percent / 100)`
     - `sgst`, `cgst`, `labour_cess` = `round(amount_as_per_approved_rate * pct / 100)`
     - `payable_total_amount = round(amount_as_per_approved_rate + sgst + cgst + igst + labour_cess + adjustment_amount)`
     - `deduction_sgst`, `deduction_cgst`, `tds`, `deposit_deduction`, `deduction_labour_cess` = `round(amount_as_per_approved_rate * pct / 100)`
     - `total_deduction = SUM(all deductions)`; `net_amount = payable_total_amount - total_deduction`.
   - **New / Copy / Edit Mode & Lock Guard:** Copy by `sr_no`; Edit Mode yellow banner; block Edit/Delete if `received_at_division IS NOT NULL` OR `advice_no IS NOT NULL`.

4. **D.Wager Salary Entry (`D.Wagers Entry`):**
   - Select `D.Wager Code`, `Salary Month` (+ Arrears), Basic Pay, Grade Pay, DA %, HRA %, Medical; Deductions: `GPF` (manual), `CPF` (auto from `daily_wagers.cpf_percent`), `P.Tax`, `Group Insurance`, `TDS`.

5. **Live RFS Reports & Printouts (Scoped to `range_id`):**
   - `RNG Budget` (`/rfs/budget`), `Workwise History` (`/rfs/workwise-history`), `Itemwise` (`/rfs/itemwise`), `Dead Stock Data` (`register_name LIKE 'D%'`), Work Order Print, Abstract Print, Voucher Report PDF (with Accounting Head Stamp `સિક્કો`), Party-wise Payment PDF, Month-wise Expenditure PDF, Car History PDF, Monthly Cash Account PDF.
```

---

## Prompt #9 — Module 7: Division Setup Settings, Voucher Scanner & Optional Bank Cheque Schedules (Legacy Videos 9, 11, 17)

```markdown
### Task: Implement Module 7 (Division Setup Settings, Voucher Scanner Endpoint & Optional Bank/Cheque Schedules)

Add/audit the following in my Laravel + MySQL DFS application:

1. **Create `division_settings` Table (Replaces Generator Data Workbook — Video 17):**
   - `id`, `division_name`, `short_code` (`CHAR(3)` uppercase — e.g. `SFS`), `forestry_type` (`Social Forestry`, `Normal Forestry`, `Wildlife Forestry`), `cardex_no`, `circle_name`, `district_name`, `treasury_code`, `ag_office_code`, `official_email`, `phone_no`, `fax_no`, `remitter_account_no`, `remitter_bank_name`, `remitter_branch_name`, `dcf_stamp_text`, `accountant_name`, `accountant_mobile` (`VARCHAR(10)`), `reconciliation_address_en`, `reconciliation_address_gu`, `timestamps`.

2. **Strengthen `places` Uniqueness & `ranges` Metadata:**
   - Enforce unique `places.place_name` per Division so Plot-wise Expenditure never merges two plots.
   - Add `rfo_email`, `rfo_mobile`, and `acf_jurisdiction` / `acf_user_id` to `ranges`.

3. **Add `voucher_scanner` Role & Quick-Scan Page (`/division/scan-voucher`):**
   - Mobile-friendly page (QR/barcode or `unique_code` input) with one-click **Mark Received at Division** and live display of `treasury_voucher_no`, `voucher_no_final`, `treasury_approval_date`, and `epayment_code`.

4. **Optional Bank Cheque Assignment & Bank Reports (Non-Departmental / SNA Schemes — Videos 9 & 11):**
   - Add `cheque_no` and `cheque_date` to `vouchers`.
   - `/advice/{advice_no}/assign-cheques`: Auto-group Advice vouchers into `SBI`, `Gramin Bank`, `D.D.`, and `NEFT (All Other Banks)`.
   - `/advice/{advice_no}/bank-reports`: Export PDF & Excel for **SBI Schedule**, **Gramin Bank Schedule**, **D.D. Statement**, **NEFT Statement (PDF + Excel)**, and **Deduction Cheque Lists**, printing `accountant_mobile` and `dcf_stamp_text` in the footer.
```

---

## Appendix — PDF / Print & Excel Output Formatting Standards (Match Google Sheets)

* **PDF Engine:** Use **`mPDF`** (`carlos-meneses/laravel-mpdf` with `autoScriptToLang = true`, `autoLangToFont = true`, and `NotoSansGujarati`) or **Headless Chrome (`spatie/browsershot`)**. Avoid `DomPDF` for Gujarati reports.
* **Excel Engine:** Use **`maatwebsite/excel`** with bold styled headers, borders, Indian number formatting (`#,##,##0.00`), frozen panes, and landscape print setup.
* **Shared Print CSS:** `table-layout: fixed; border-collapse: collapse;`, repeating `thead { display: table-header-group; }`, `tr { page-break-inside: avoid; }`, `0.5pt solid #333` borders, right-aligned `.num` columns.
* **Exact Paper, Margins & Typography:**
  * **Office Order PDF (હુકમ):** A4 Portrait | Margins `12/12/14/12mm` | Header `11–12pt`, Table `9–9.5pt`.
  * **Form No. 35 New:** A4/Legal Landscape | Margins `8/7/10/7mm` | Title `11pt`, Table `7–7.5pt` (Full Compact, zero clipping).
  * **LC Sheet & Wing-wise Report:** A4 Landscape | Margins `8/7/10/7mm` | Title `11pt`, Table `7.5–8pt`.
  * **Unit Register 2.0 / Advice+Range:** Legal Landscape | Margins `6/6/8/6mm` | Title `10pt`, Table `6.5–7pt`.
  * **Treasury Payment / Deduction / Bank Schedules:** A4 Landscape | Margins `8–10mm` | Title `11pt`, Table `8–9pt`.
  * **RFS Voucher Printout & Work Order:** A4 Portrait | Margins `10/10/12/10mm` | Title `11pt`, Table `8.5–9pt` (with Accounting Head Stamp `સિક્કો`).
