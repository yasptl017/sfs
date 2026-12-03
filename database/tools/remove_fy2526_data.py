"""
Removes the financial-year 2025-26 data (user decision 1 Dec 2026), KEEPING:
  - the plot information: range_locations of 2025-26 (and the staged location / plot sheets they came from)
  - rows that 2026-27 data depends on: SOR item SN01-2024-25/64 (used by 2026-27 vouchers, not in the 2026-27 SOR list),
    D.Wager DW2/32 of range 10 (paid in 2026-27, only in the 2025-26 register)
  - the financial_years row of 2025-26 (the kept rows point to it)
Backup taken before: e:\\Projects\\Forest\\_backups\\sfs_before_fy2526_removal_*.sql
All-or-nothing; prints counts before / after; checks that no 2026-27 row changes.
    python -I -X utf8 database/tools/remove_fy2526_data.py
"""
import os
import re
import sys

import pymysql

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
E = {}
for line in open(os.path.join(ROOT, ".env"), encoding="utf-8"):
    m = re.match(r"^([A-Z_]+)=(.*)$", line.strip())
    if m:
        E[m.group(1)] = m.group(2).strip('"')
db = pymysql.connect(host=E["DB_HOST"], port=int(E["DB_PORT"]), user=E["DB_USERNAME"], password=E["DB_PASSWORD"], database=E["DB_DATABASE"], charset="utf8mb4", autocommit=False)
cur = db.cursor()
cur.execute("SELECT code, id FROM financial_years")
FY = dict(cur.fetchall())
fy1, fy2 = FY["2025-26"], FY["2026-27"]

FY_TABLES = ["voucher_versions", "vouchers", "allotment_net_adjustments", "allotments_to_range", "allotments_from_circle", "allotment_adjustments", "cash_accounts",
             "deduction_cheques", "district_allotments", "d_wager_salaries", "d_wager_arrears", "summary_entry_cells", "lc_entries", "sf_beneficiaries", "wl_beneficiaries",
             "party_registrations", "division_tender_parties", "d_wagers", "sor_items", "tender_items", "estimate_items", "bhav_patrak_items", "wl_tender_items",
             "party_additional_limits", "cancelled_cheques", "lookups", "budget_codes", "range_locations"]


def counts(fy):
    out = {}
    for t in FY_TABLES:
        cur.execute(f"SELECT COUNT(*) FROM {t} WHERE financial_year_id=%s", (fy,))
        out[t] = cur.fetchone()[0]
    cur.execute("SELECT COUNT(*) FROM voucher_items i JOIN vouchers v ON v.id=i.voucher_id WHERE v.financial_year_id=%s", (fy,))
    out["voucher_items"] = cur.fetchone()[0]
    return out


def fingerprint2():
    """sums that must not change for 2026-27"""
    q = {
        "vouchers": "SELECT COUNT(*), ROUND(SUM(payable_total_amount),2), ROUND(SUM(net_amount),2) FROM vouchers WHERE financial_year_id=%s",
        "items": "SELECT COUNT(*), ROUND(SUM(i.amount),2) FROM voucher_items i JOIN vouchers v ON v.id=i.voucher_id WHERE v.financial_year_id=%s",
        "allot": "SELECT COUNT(*), ROUND(SUM(amount),2) FROM allotments_to_range WHERE financial_year_id=%s",
        "lc": "SELECT COUNT(*), ROUND(SUM(amount),2) FROM lc_entries WHERE financial_year_id=%s",
        "sor": "SELECT COUNT(*) FROM sor_items WHERE financial_year_id=%s",
        "loc": "SELECT COUNT(*) FROM range_locations WHERE financial_year_id=%s",
        "bc": "SELECT COUNT(*) FROM budget_codes WHERE financial_year_id=%s",
    }
    out = {}
    for k, s in q.items():
        cur.execute(s, (fy2,))
        out[k] = cur.fetchone()
    return out


before1, before2, fp = counts(fy1), counts(fy2), fingerprint2()

# --- what to keep (dependencies of 2026-27 + plot info)
cur.execute("SELECT id FROM sor_items WHERE financial_year_id=%s AND divi_code=%s", (fy1, "SN01-2024-25/64"))
keep_sor = [r[0] for r in cur.fetchall()]
cur.execute("SELECT id FROM d_wagers WHERE financial_year_id=%s AND range_id=10 AND d_wager_code='DW2/32'", (fy1,))
keep_dw = [r[0] for r in cur.fetchall()]
cur.execute("SELECT DISTINCT staging_sheet_id FROM range_locations WHERE financial_year_id=%s AND staging_sheet_id IS NOT NULL", (fy1,))
keep_sheets = {r[0] for r in cur.fetchall()}
for t, ids in (("sor_items", keep_sor), ("d_wagers", keep_dw)):
    if ids:
        cur.execute(f"SELECT DISTINCT staging_sheet_id FROM {t} WHERE id IN ({','.join(map(str, ids))}) AND staging_sheet_id IS NOT NULL")
        keep_sheets |= {r[0] for r in cur.fetchall()}
cur.execute("SELECT id FROM staging_sheets WHERE source_file LIKE %s", ("%107 Sabarkantha SF 25-26 Generator Template.xlsx",))
keep_sheets |= {r[0] for r in cur.fetchall()}   # the plot / place set-up workbook (Round, Beat, Plot List, MasterData)
print("keep: SOR items", keep_sor, "D.Wagers", keep_dw, "staged sheets", len(keep_sheets))

# --- delete (children first)
cur.execute("DELETE FROM voucher_versions WHERE financial_year_id=%s", (fy1,))
cur.execute("DELETE i FROM voucher_items i JOIN vouchers v ON v.id = i.voucher_id WHERE v.financial_year_id=%s", (fy1,))   # join form: MariaDB 10.4 runs IN (subquery) row by row
for t in ["vouchers", "allotment_net_adjustments", "allotments_to_range", "allotments_from_circle", "allotment_adjustments", "cash_accounts", "deduction_cheques",
          "district_allotments", "d_wager_salaries", "d_wager_arrears", "summary_entry_cells", "lc_entries", "sf_beneficiaries", "wl_beneficiaries", "party_registrations",
          "division_tender_parties", "tender_items", "estimate_items", "bhav_patrak_items", "wl_tender_items", "party_additional_limits", "cancelled_cheques", "lookups"]:
    cur.execute(f"DELETE FROM {t} WHERE financial_year_id=%s", (fy1,))
cur.execute(f"DELETE FROM d_wagers WHERE financial_year_id=%s{' AND id NOT IN (' + ','.join(map(str, keep_dw)) + ')' if keep_dw else ''}", (fy1,))
cur.execute(f"DELETE r FROM sor_rates r JOIN sor_items s ON s.id = r.sor_item_id WHERE s.financial_year_id=%s{' AND s.id NOT IN (' + ','.join(map(str, keep_sor)) + ')' if keep_sor else ''}", (fy1,))
cur.execute(f"DELETE FROM sor_items WHERE financial_year_id=%s{' AND id NOT IN (' + ','.join(map(str, keep_sor)) + ')' if keep_sor else ''}", (fy1,))
cur.execute("DELETE FROM budget_codes WHERE financial_year_id=%s", (fy1,))
# staged rows of the 2025-26 workbooks (rows cascade with their sheet), except the sheets behind the kept rows
cur.execute("SELECT id FROM staging_sheets WHERE source_file LIKE %s", ("%25-26%",))
drop_sheets = [r[0] for r in cur.fetchall() if r[0] not in keep_sheets]
for i in range(0, len(drop_sheets), 200):
    chunk = drop_sheets[i:i + 200]
    cur.execute(f"DELETE FROM staging_rows WHERE staging_sheet_id IN ({','.join(map(str, chunk))})")
    cur.execute(f"DELETE FROM staging_sheets WHERE id IN ({','.join(map(str, chunk))})")

after1, after2, fp2 = counts(fy1), counts(fy2), fingerprint2()
print(f"\n{'table':28}{'2025-26 before':>16}{'after':>8}{'2026-27 before':>16}{'after':>8}")
for t in before1:
    print(f"{t:28}{before1[t]:>16}{after1[t]:>8}{before2[t]:>16}{after2[t]:>8}")
cur.execute("SELECT COUNT(*), COALESCE(SUM(CHAR_LENGTH(cells)),0) FROM staging_rows")
print("staging rows left:", cur.fetchone(), "; staged 25-26 sheets removed:", len(drop_sheets), "kept:", len(keep_sheets))
problems = []
if before2 != after2 or fp != fp2:
    problems.append(f"2026-27 data changed! {before2} -> {after2}; {fp} -> {fp2}")
if after1["range_locations"] != before1["range_locations"]:
    problems.append("plot information changed")
if after1["vouchers"] or after1["voucher_items"] or after1["budget_codes"]:
    problems.append("2025-26 vouchers / budget codes left")
if problems:
    db.rollback()
    print("ROLLED BACK:", *problems, sep="\n  ")
    sys.exit(1)
db.commit()
print("\nCOMMITTED: 2025-26 data removed; plot information and the 2 rows 2026-27 depends on kept; 2026-27 unchanged.")
