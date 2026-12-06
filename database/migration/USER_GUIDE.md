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

