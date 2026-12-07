# Quick guide

**Sign in** with your office username (the range name in lower case, e.g. `himatnagar`, or `division`) and the temporary password from the credentials file given to you. Change it under *Password* after the first sign-in.
**Financial year**: the box in the top bar. All screens show the selected year (2026-27 is the current one).

## Range office
- **All Vouchers** - everything entered for your range. Search by party, bill no., description, advice/voucher no.; filter by type, month, budget code, treasury status. Open a voucher to see items, amounts and earlier versions; **Print voucher** gives a printable page.
- **New voucher**: the green "+ New ..." buttons on the Vouchers page (or the *Voucher Entry* menu). Pick the budget code (scheme fills in), round -> beat -> place, pick the party/beneficiary/D.Wager from your register, add work items; totals are calculated as you type. **Copy entry** repeats an earlier voucher.
- **Edit / Delete** a voucher from its page - possible until the Division puts it in an advice. The old version is always kept.
- **Allotment vs Expenditure**: your allotment, data entered and what is left, per budget code.
- **Registers & Rates**: your parties, beneficiaries, D.Wagers; SOR, tender rates, estimates.

## Division office
- **All Vouchers** for all ranges (filter by office).
- **Process bill**: *Not yet received* tab - mark vouchers received; *Ready to process* tab - select vouchers, choose the bill type and date, create the advice. Open an advice to enter treasury details, GST challan no., change date / bill register / order no., assign final voucher numbers, or delete it (not once the treasury approved it).
- **Allotment from Circle / to Range / Adjustment**, **L.C. entries**, **Cash account**, **Party registration (tender parties)** as before.
- **Allotment vs Expenditure** and **Registers & Rates -> Budget position** show circle, adjusted, distributed and pending allotment per budget code.
- **Switch role** (bottom of the left menu): choose one of your ranges and press *Switch role* to work exactly as that range (enter, change, print). An amber bar shows that you are switched; press **Return to Division** when done (logging out also ends it). The range's password cannot be changed while switched. Every switch (start and end time) and every change made (screen, submitted values, old and new value of each changed field) is logged.

- **Process bill rules**: an advice is made per *scheme + object class* (select vouchers of several schemes and one advice per group is created); the page shows each group's selected total against the **L.C. in hand** (L.C. issued - expenditure approved by the treasury) and blocks the advice when it is more; the bill order outward no. is required; the EDP code-wise totals are shown on the advice. **Treasury details**: *Approved* needs voucher no. + date, *Query* needs the return date + reason, *Pending* clears the treasury fields (the GST challan no. is kept).
- **Printed papers of an advice** (buttons on the advice page): **Office order (હુકમ)** - EDP breakup, statutory lines (GST, Labour Cess 9528, Income Tax 9510, P.Tax 9570, SD 9600, GPF 9531, NPS 9534), grand total in words, DCF / account-branch stamp boxes (options on the page; header, subject and stamp text can be saved as default); **Treasury payment report** and **Range-wise treasury payment** (Excel / CSV too).
- **Excel / CSV of reports**: Monthly reports (deduction tables, GPF / NPS, e-payment, challan, pay slips) and Form 35 / Cash book have Excel and CSV buttons on the print page; files are named like `Deductions_SimpleReceiptContingency_Jun_2026-27.xlsx`. Excel files use Indian number grouping (12,34,567.00), borders, a shaded header and landscape page setup.

- **Bank schedules (SNA advices)**: the *Bank schedules* button on an SNA advice groups its payments by the party's bank - SBI, Gramin Bank, D.D. and NEFT (all other banks). Enter the first cheque number to number a group's cheques one after the other; print, Excel or CSV per group (remitter account, accountant name and mobile are entered once on that page). The *Advices* list has a **GST challan** filter showing advices with GST deducted and no challan number yet.
- **Wing-wise Report** (Reports menu): allotment, L.C., P_Exp, C_Exp, Total_Exp, LC in hand, pending and percentages by Wing -> Operating head -> Scheme -> Object class with subtotals; choose month, payment mode and wings; print, Excel or CSV.

## Administrator
- **Role switch log**: every switch of a division user into a range - who, which range, start / end time (IST), how it ended, number of saves and changed records; *Details* lists each change with old and new values. Only the administrator can open it.

## Lists: sorting, search, export
- **Sort**: click a column heading (▲ ascending, click again ▼ descending; *clear sort* returns to the normal order). Sorting covers all records, not only the page shown.
- **Search** boxes search every record (press Enter); press **/** anywhere to jump to the search box.
- **Rows** per page: 25 / 50 / 100 / 200. Long lists have a *Page _ of _ Go* box; **Alt + ← / →** = previous / next page; the column headings stay visible while scrolling; the ↑ button returns to the top.
- **Export** (above each list): **CSV**, **Excel** (.xlsx - numbers stay numbers, header row frozen with filters) or **PDF** (opens a print page - choose *Save as PDF*). The export contains every record matching the current filters and search, in the current sort order, with the filters printed at the top.

## Good to know
- Allotment from Circle: the **newest** entry of a budget code is its current allotment (entries are cumulative restatements, they are not added up).
- Vouchers marked **"older export only"** exist in an earlier export but not in the latest register; please review them and delete any that should not exist.
- The report screens marked *Not yet connected* will be switched over to the migrated data next.

## Two financial years (added 25 Nov 2026)
The header switcher shows **2025-26** and **2026-27**; every screen follows it. 2025-26 holds 17,704 vouchers, its allotments, cash account, cheque register, SF beneficiaries and the D.Wager salary / arrears registers (Registers & Rates -> *D.Wager salary register*, *D.Wager arrears register*, *Deduction cheques*). Pay slips of 2025-26 show days worked, leaves and basic pay from the D.Wager salary register. 2025-26 records the treasury result by month only (no date) and uses payment modes IFMS and PFMS.

## Voucher entry checks (added 6 Dec 2026)

- A voucher cannot take a range past the allotment it holds for that budget code. The message shows the allotment, what is already billed and how much it is short. Saving a correction that does not increase the amount is still allowed.
- Per item: work start cannot be before the work order date, work end cannot be before work start, and the same SOR / tender code cannot be used twice in one voucher.
- Once the Division has marked a voucher Received, or it is in an advice, the range can no longer edit or delete it.

## Party checks and recalculation (added 6 Dec 2026)

- Party registration now checks: PAN (ABCDE1234F), GSTIN (15 characters, required when SGST or CGST is deducted), mobile (exactly 10 digits) and Aadhaar (exactly 12 digits). PAN and GSTIN are saved in capitals.
- If a party's percentages are changed (approved %, SGST, CGST, IGST, labour cess, deposit, TDS), that party's vouchers that are not yet in an advice are marked "needs recalculation". The range can open them even if the Division already received them, must re-select the party so the approved % is refreshed, check the amounts and save. Until then they cannot go into an advice (greyed out on the Process Bill list). Vouchers already in an advice are never changed.

## Allotment safeguards (added 6 Dec 2026)

- A lower Circle allotment, or editing / deleting a Circle entry, is refused if the code's adjusted allotment would drop below what has already been given to ranges. Take the allotment back from the ranges first.
- A transfer (adjustment) cannot be edited down or deleted if the receiving code has already given that money to ranges.
- A reduction in a range's allotment cannot go below what the range has already billed on that code, and a target cannot go below zero.
- The Allotment Adjustment page shows a check line: sum of Circle allotments = sum of adjusted allotments. A red warning appears if they ever differ.

## Live reports, banks and vehicles (added 6 Dec 2026)

- **Live reports** (menu): Partywise Payment, Plotwise Summary, Dead Stock Data, Itemwise, Workwise History, Car History, ModelWise (month, optional pending only), Scheme + Range, Circle Allotment History and Range Allotment History (date condition: any / before / after / between / on). Each page states its definition, and exports to Excel, CSV and print. A range sees only its own vouchers; the allotment ledgers are for the Division.
- **Banks** (Division): the cheque-issued-to name (default THE MANAGER <BANK>) and the special modes Party Cheque / D.D. The list starts with every bank already used by parties and vouchers.
- **Vehicles**: each range keeps its cars (number like GJ-09-AB-1234, model, holding officer). On a voucher the range can pick the vehicle, and Car History then lists the bills per vehicle.

## Master00 and RNG reports (added 6 Dec 2026)

All are under Live reports and export to Excel, CSV and print / PDF.
- **RNG Budget** (range, or the Division per range): allotment against data entered, expenditure and the pending positions, per budget code, with totals and a progress bar.
- **LC Sheet**, **Summary** (monthly Circle requirement), **Unit Register**, **Unit Register 2.0**, **Wing-wise Unit Register**, **Advice + Range** (cross-tab and register) - Division only.
- **Summary entries**: on the Summary page, use "Summary entries" to type, per budget code and month, a change in pending vouchers, a change in requirement and a remark. Empty rows are not stored.
- **Query builder**: choose the columns, up to three filters (=, !=, contains, >, <, >=, <=, between) and an order; export exactly what you see. A range sees only its own vouchers.
- **Detail posting**: on an advice, the "Detail posting" button prints every voucher by range with deductions, range subtotals, a grand total and the signature block.
- The definitions and the checks against real data are in docs/VERIFICATION_REPORT.md.

## Registers & Rates - add, change and delete

Every register has paging, search, filters, sorting and Excel / CSV / PDF export. Most can now also be changed from the list:

| Register | How to change it |
|---|---|
| D.Wager register | **+ Add record** / **Edit** (range logins: own office only; PAN and IFSC are checked) |
| SOR, Tender rates, Estimates, Bhav Patrak, WL tender / MOU | Division only. Office can be "All ranges". Estimates and WL tender work out amount = rate x quantity. SOR also has dated rates on the Edit page. |
| District-wise allotments, Deduction cheques, Party additional limits, Cancelled cheques, Lists & office settings | Division only |
| Parties, Tender parties, SF / WL beneficiaries, Cash account, Allotments to ranges | The page has a button to the full screen that already existed |
| Budget position, D.Wager salary / arrears | Calculated - they change through their own screens, not here |

Safeguards: a code that vouchers already use (SOR / tender / estimate / Bhav Patrak code, D.Wager code) cannot be renamed or deleted. Duplicate codes in the year are refused. Every add / change / delete is kept in `register_changes` (who, when, old and new values). An empty register says "No records yet" and offers **Add one**.

## Scanner, Pending Vouchers, ModelWise 2.0, rate lookup, bank details, month-wide numbers

- **Voucher scanner** (Division menu -> Scan voucher; `/division/scan-voucher`): type or scan a voucher's code (printed on the voucher print as "Voucher code (for scanning at the Division)"), see its status, treasury voucher no., final voucher no., treasury approval date and ePayment code, and press **Mark received at Division**. Rejected vouchers and vouchers that need recalculation cannot be received. The Division creates **Scanner logins** (Division menu): such a login sees only the scan page.
- **Pending Vouchers** (Live reports): every non-rejected voucher the treasury has not approved, with where it waits (range / Division / treasury); filters: range, entry type, scheme, position. Totals agree with the pending figures of the LC Sheet and Summary.
- **ModelWise 2.0** (Live reports): by scheme and model for a month; multi-select scheme, model and range (Division included), expenditure-% range, Pending-only switch. With no range chosen the allotment is the Circle allotment; with ranges chosen it is what was distributed to them.
- **Rate lookup on the voucher form**: after typing an item code (and the work-order date) the form suggests the rate - for SOR the rate in force on the work-order date, for tender / Bhav Patrak / estimate codes their rate. It only fills empty description / unit / rate fields; anything typed is kept.
- **Party bank details**: account no., IFSC and branch are required for a normal bank; **Party Cheque** and **D.D.** need none. IFSC must look like SBIN0001234 (an IFSC an old party already had is not re-checked); account no. is at most 30 characters.
- **Final voucher numbers**: given to ALL approved vouchers of the month and payment mode together (IFMS = Simple Receipt + Contingency, in one run), from the advice page or the Final Voucher page - never to one advice alone. Only treasury-approved advices; approved advices cannot be deleted, so numbers already given do not move.

## Party payment limits (Division)

**Division > Party limits**
1. Enter the **default yearly limit per party** and save (0 = no default limit). It applies to every party without a limit of its own, for the selected financial year.
2. The table lists every party with vouchers this year: paid to date (payable total of its vouchers, rejected ones left out, all ranges and the Division together), limit, balance and status - Within limit, Near limit (90 % or more), Over limit, No limit.
3. To change one party, type a new limit (and an optional remark) in its row and press Save. "Back to default" removes the individual limit.
4. When a party is over its limit, the Division dashboard shows a red notice with a link to the Over-limit list.
5. Voucher entry (range or Division) is refused when it would take a party past its limit - the message names the limit, amount already paid and the excess. A save that does not raise the party's total (e.g. correcting an older voucher) is still allowed. Raise the party's limit here and the voucher can then be saved.
Every change is logged (who, old and new value) in the register change history.

## ACF, B.T. Bill Entry, districts, division settings, scheme groups, cheque date, treasury Pending

- **ACF login** (Division > Division settings > ACF logins): create the login, then assign it to ranges in the "Ranges" table (ACF login column). An ACF sees only **Verify vouchers**: the vouchers of its ranges that have no advice yet. Tick and **Verify** (stores the date in the voucher's "approved by ACF"), or **Reject** with a reason. It can open a voucher read-only. Verification does not stop the Division from raising an advice - it is a record of the ACF's check.
- **Range details**: RFO e-mail, RFO mobile (10 digits) and ACF jurisdiction are kept per range on the same page.
- **Division settings**: office details (short code of 3 letters, forestry type, cardex, circle, treasury / AG codes, remitter account, accountant name and 10-digit mobile, DCF stamp text, reconciliation addresses). Saving keeps the office-order settings and letterhead in step.
- **B.T. Bill Entry**: the sixth entry type (Entries menu); behaves like the other bill entries - allotment and party-limit checks, totals, lock after the Division receives it.
- **Districts & talukas**: Division > Districts & talukas. Choosing a taluka on a beneficiary form fills in its district. DBT codes can be added; a name used on a voucher or beneficiary cannot be renamed or deleted.
- **Scheme groups** (Form 35 and Cash Book): Division > Scheme groups. Create (2 or more schemes), Extend (add), Replace (set the whole list), Deactivate / Reactivate. A scheme can sit in one active group only. Every step is logged.
- **Cheque date**: assigning cheque numbers on the bank schedule now also takes the cheque date (today by default); it is shown in the schedule Excel and print.
- **Treasury status**: a new advice starts as **Pending** (older advices that show blank are treated the same).

## Tender Entry: tender parties, auto tax, remaining allotment and party limit

- **Tender code** is now a list. Choosing one narrows the "Pick from the register" list to that tender's parties. The list holds the Division's **active** tender parties that are for all ranges or for your range (deactivated parties and other ranges' parties are not offered).
- Picking a party fills bank, PAN, GST, approved % **and the tax / deduction amounts** worked out from the party's percentages (SGST, CGST, IGST, labour cess, their deductions, TDS, deposit - each rounded to the rupee). Type over any of them and that field stops following the party.
- A new Tender Entry cannot use a deactivated party or one registered for another range. A code the register does not know is not blocked.
- Under **Budget code** the form shows the **allotment left**; under the register picker, the party's **yearly limit, paid and left**. Both turn red and say how far over this voucher is (the same limits that stop the save).
- Free, D.Wager and beneficiary entries keep their own registers.

## D.Wager salary entry, and target limit on Allotment to Range

- **D.Wager salary** (Entries > D. Wagers Salary): pick the D.Wager from the register, then fill the **Salary calculation** panel - month, year, pay scale, working and leave days, basic pay, grade pay, D.A. %, HRA %, medical allowance, CLA - and press **Work out salary & fill the lines**. The six lines (Basic Pay, Grade Pay, D.A., Medical Allowance, HRA, CLA) are filled in, **CPF** is set from the D.Wager's CPF % (of basic + grade pay + D.A.), and the printed description is written if it is empty. D.A. and HRA are on basic + grade pay, rounded to the rupee. GPF, professional tax, group insurance and TDS are typed in the deductions. Every figure can still be changed. (These rules reproduce the stored salary vouchers exactly, e.g. basic 27,600: D.A. 60 % = 16,560, HRA 8 % = 2,208, CPF 10 % = 4,416.)
- D.Wager **arrears** entries keep the manual lines.
- **Allotment to Range**: the target given to ranges may not pass the Circle's target (shown as "pending target"). Where the Circle fixed no target there is nothing to check; reductions are not limited by it.

## Order numbers, remarks and Active flags

- **L.C. entry**: new fields *L.C. order no.* and *Remarks*; the login that created the entry is recorded.
- **Allotment from Circle**: *Order no.* and *Remarks*. **Allotment to Range** and **Allotment Adjustment**: *Order no.* (they already had a remark). Both fields are in the Excel / PDF export of the Circle and L.C. lists.
- **Vehicles** and the **D.Wager register** have an **Active** tick. An inactive vehicle or D.Wager is not offered on new vouchers (a vehicle already on a voucher stays selectable when you edit it). Existing records are all Active.

## QR code on the printed voucher

The voucher print now shows a **QR code** beside the barcode; both carry the same voucher code (e.g. 1070022/2). Either can be scanned on the Division's Scan voucher page - a scanner (or a phone scanner app that types into the box) enters the code and the voucher opens.

## Sending a received voucher back to the range (Unlock for correction)

If a range must correct a voucher the Division has already received, the Division opens the voucher (All Vouchers > the voucher, or the Scan voucher page) and uses **Unlock for correction**, entering the reason.
- The voucher goes back to **Not Received**, so the range can edit it. The reason is saved in the voucher's history and shown to the range as the "Remark by Division".
- After the range re-saves it, the Division receives it again (scan or tick) as usual.
- Only the Division can do this, and only while the voucher has **no advice** and is not rejected. If the voucher is already in an advice, delete the advice first.

## Rejected Vouchers Report

Division login: **Reports > Live reports > Rejected Vouchers Report**. Choose the From and To date (both included, default: 1st of this month to today) and optionally ranges, press **Show**, then download with **Excel**, **CSV** or **Print / PDF**. Each row shows the rejection date, range, voucher, party, amounts and the reason for rejection. A voucher appears by its rejection date.

## Reports Centre - every statement in one place

Division login: **Monthly Reports > Reports Centre (all statements)**. Choose the month, month/year, payment mode and bill type once at the top; every tile opens in a new tab and has **PDF, Excel, CSV and Print** buttons.

| Group | Statement | Where else |
|---|---|---|
| 1. One advice (bill) | Office order (હુકમ) with the head, class, EDP code and an optional **party-wise payment** list; Treasury payment; Range-wise treasury payment; Detail posting (with the head-wise posting table); **Billwise party payment; GST report; GST billwise; TDS report; Income-tax schedule (TDS bill); GPF, NPS, P.Tax reports** | Bill / Advice > Process Bill (Advice) > open the advice > buttons at the top |
| 2. Recoveries, month or year | GST billwise (ePayment code, treasury voucher), GST report, TDS (9510), Labour cess (0230), P.Tax (9570); **Bill tracking** (every bill posted in the month) | Monthly Reports > Deduction Reports (older layout) |
| 3. Monthly accounts | Form-53 Abstract (D-36), **Form No. 53 cash account** (certificate, cover, receipt side, debit side), **Reconciliation - expenditure** (scheme and object head by month), **Reconciliation - receipt**, **Certificate** and **Forwarding letter** (Gujarati), ePayment schedule (Form 63) | Monthly Reports |
| 4. Cash book | Form 35, vouchers sorted, final voucher numbers, cash book title / sticker / certificate / credit / debit | Monthly Reports > Final Voucher / Cashbook |
| 5. Allotment, L.C., position | RNG budget, LC sheet, summary, unit registers, ModelWise, pending and rejected vouchers, query builder | Live reports |

Things to fill in once (Division settings and Office profile): the **reconciliation address (Gujarati)** and **circle name** (certificate, forwarding letter, Form 53 cover); **DDO name, DDO code, TAN** (Office profile) and cardex no., phone, e-mail (Division settings) for the income-tax schedule; the **accountant name and mobile** printed as "Contact:" under the GST report.

Notes: the head code printed on the office order and ePayment schedule (026-4406-01-101-10-00-C6) is read from the Form 53 scheme table; a scheme that is not in the table is flagged instead of guessed. Receipts in the reconciliation are the Cash Account (challan) entries other than forest deposits. GPF is printed under head 9533 as on the sample office order.

## Registers & Rates - overview, search, filters and editing

- **Where:** sidebar > **Registers & Rates** > **All registers (overview)**. The overview groups every register you may open (Parties & beneficiaries, Rate lists, Budget & allotments, Other registers), shows how many records each has, and has a "Find a register" box plus **Open / search** and **+ Add** buttons. The sidebar list is grouped the same way.
- **Inside a register:** search box, dropdown filters (office and the register's own columns), click a column heading to sort, "Rows" to choose the page size, page numbers at the bottom, and PDF / Excel / CSV export of the whole filtered list.
- **Edit:** **Edit** on a row (or **+ Add record**). Rate lists, D.Wagers, deduction cheques, party limits, cancelled cheques, lists, district allotments and now the **D.Wager salary** and **D.Wager arrears** registers can be changed. Every change is recorded.
- **D.Wager salary:** you enter pay, allowances and deductions; **Total, Total deduction and Net amount are worked out when you save**.
- **D.Wager arrears:** amounts (which may be negative) are entered as worked out - they are not recalculated.
- A range login can add and edit only its own office's rows.
