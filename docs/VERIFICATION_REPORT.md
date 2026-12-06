# Verification report - Master00 / RNG reports (6 Dec 2026)

Seven reports were added from the column definitions supplied in the request. Each one is a live query (nothing is copied or stored), scoped to the signed-in financial year, and exports to Excel, CSV and print / PDF with the same columns and a total row.

## How the figures were checked

1. **Automated tests** (`tests/Feature/Master00ReportsTest.php`, `LiveReportsTest.php`): a small data set with a known answer for every bucket (pending at range / at Division / advice passed / at treasury / approved, plus a rejected voucher that must never count). The whole suite: **181 tests, all passing** (re-run after the Division fix).
2. **Real 2026-27 data** (SF Sabarkantha division, month = latest approved month, Nov): every figure below was compared with a second, independent source.

| Report | Real-data result | Compared with | Agrees |
|---|---|---|---|
| LC Sheet | 30 scheme + class rows; allotment 685,194,758; total expenditure 310,260,448; L.C. issued 393,023,464 | Wing-wise Report (same month): 685,194,758 / 310,260,448 / 393,023,464 | Yes |
| Summary (Circle requirement) | 38 rows; allotment 685,194,758; L.C. 393,023,464; total expenditure 310,260,448 | LC Sheet totals | Yes |
| RNG Budget (Division + 13 ranges added up) | allotment 460,220,577; data entered 343,344,883; expenditure 310,260,448 | direct totals from the allotment and voucher tables: identical | Yes |
| Unit Register (Division first) | expenditure Apr-Nov 310,260,448; allotment 460,220,577 | LC Sheet total expenditure 310,260,448, RNG Budget and the tables | Yes |
| Advice + Range (Division first) | 146 advices; cross-tab total = register total = 317,893,193 | payable of all advised vouchers in the database | Yes |
| Detail Posting (advice 5023) | 12 vouchers, payable 552,127, net 532,810 | payable of that advice in the database | Yes |
| Query Builder | default columns, 7,498 rows; payable 343,344,883 (rejected vouchers excluded by default) | RNG Budget data entered 343,344,883 | Yes |

Speed on the real data: LC Sheet 0.5 s, Summary 0.4 s, the others under 1 s.

## Problems found and fixed while verifying

- **Query Builder crashed on MySQL** although it passed on the test database: `range` is a reserved word in MySQL and was used as a column alias. All aliases are now quoted.
- **Detail Posting crashed on a real advice** with many vouchers (an array used as a sort key). Now sorted by range, budget code, voucher serial; a test with several ranges was added.

## Definitions chosen (the request left these open - please confirm)

- **Position of a voucher** (`app/Support/VoucherBuckets.php`): rejected vouchers never count. *Data entered* = all others. *Pending at range* = no advice and not received by the Division. *Pending at Division* = received, no advice. *Pending at RNG & advice passed* = advice exists but not marked received. *Pending at treasury* = in an advice and not approved. *Expenditure* = treasury status Approved.
  The data holds "Received" / "Not Received" (not an empty value), so "not received" means anything other than "Received".
- **Allotment** in the LC Sheet and Summary is the latest Circle entry up to the month-end - the same definition as the existing Summary and Wing-wise reports, which was proven against the sheets. The request mentions `adjusted_allotment`; transfers between budget codes are not added on top, because that would not agree with those reports. If you want adjusted allotment, say so and I will add the transfers.
- **Pending figures are the position today**, not at the month-end; expenditure and L.C. follow the chosen month.
- **Summary "change in pending vouchers", "change in requirement" and remarks** were not stored per budget code in the old data (the sheet had only two unlinked "change in requirement" cells of 6, in July, with no budget code). A new table `summary_entries` and a page to type them were added; nothing was invented, so every change starts at 0.
- **Units** in the Unit Registers, Advice + Range, Detail Posting and the RNG Budget range filter are the Division office first (allotment 76,143,534; expenditure 72,462,116; data entered 72,489,410), then the range logins in the sheet's order (Himatnagar, Idar, Vadali, ...). An earlier version left the Division out, which caused a 72,462,116 gap between the Unit Register and the LC Sheet; it is fixed and the two now agree.
- **Query Builder** has an "Exclude rejected vouchers" box, ticked by default, so default totals agree with the other reports. Untick it to see rejected vouchers too.
- **Operating head -> scheme -> object class**: each scheme + class sits under exactly one operating head in the data, so L.C. issued is never counted twice.

## What was not done

- The old data has no values for several of the requested "change" and "remarks" fields (above); they begin empty.
- Layouts were checked in tests and on real data, not by looking at the printed pages. Please print one of each (LC Sheet, Detail Posting) and check the page fit.
- The new report pages (not the Detail Posting print page) use the shared print layout. Detail Posting has its own A4 landscape page with the signature block taken from the office-order setting (`dcf_stamp_text`).
