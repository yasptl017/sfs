<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\BudgetCode;
use App\Models\User;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\ListTools;
use App\Support\VoucherBuckets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Master00 / RNG reports built from the live vouchers, allotments and L.C. entries. Position definitions are in VoucherBuckets;
 * expenditure and allotment follow ExpenditureReport (the definitions proven against the sheets).
 */
class Master00Controller extends Controller
{
    private const RANGE_ORDER = ['Division', 'Himatnagar', 'Idar', 'Vadali', 'Prantij', 'Talod', 'Khedbrahma', 'Vijaynagar', 'Modasa', 'Dhansura', 'Bayad', 'Malpur', 'Meghraj', 'Bhiloda'];

    // ------------------------------------------------------------------------------------------ helpers
    private function division(Request $request): User
    {
        $u = $request->user();
        abort_unless($u->isDivision(), 403);

        return $u;
    }

    /** The division's ranges in the sheet's order (any others after, by name). */
    private function ranges(User $division)
    {
        return $division->units()->sortBy(fn ($r) => [($i = array_search($r->name, self::RANGE_ORDER, true)) === false ? 99 : $i, $r->name])->values();
    }

    private function month(Request $request): string
    {
        $m = $request->query('month');

        return in_array($m, ExpenditureReport::MONTHS, true) ? $m : (ExpenditureReport::latestApprovedMonth(CurrentFinancialYear::id()) ?? 'Apr');
    }

    private function monthOptions(): array
    {
        return array_combine(ExpenditureReport::MONTHS, ExpenditureReport::MONTHS);
    }

    private function pct(float $a, float $b): float
    {
        return $b > 0.005 ? round($a / $b * 100, 2) : 0.0;
    }

    /** @param array<string, mixed> $spec title, definition, filters, kpis, columns, rows, filterLines, filename, [note, tabs, tab, links] */
    private function respond(Request $request, array $spec): Response
    {
        if ($format = ListTools::exportFormat($request)) {
            $cols = array_map(fn ($c) => [$c[0], $c[1], ($c[2] ?? 'text') === 'pct' ? 'number' : ($c[2] ?? 'text')], $spec['columns']);

            return ListTools::export($format, $spec['title'], $cols, $spec['rows'], $spec['filterLines'] ?? [], ($spec['filename'] ?? str_replace(' ', '', $spec['title'])).'_'.CurrentFinancialYear::model()->code);
        }
        $spec += ['filters' => [], 'kpis' => []];

        return response()->view('admin.reports.grid', ['spec' => $spec]);
    }

    /** Footer row: sums the numeric columns listed in $sumKeys over the plain rows; the label goes in the second column. */
    private function totalRow(array $rows, array $columns, array $sumKeys, string $label = 'Total'): array
    {
        $plain = array_filter($rows, fn ($r) => empty($r['_class']));
        $t = ['_class' => 'grand-total-row'];
        foreach ($columns as $i => $c) {
            $t[$c[1]] = in_array($c[1], $sumKeys, true) ? array_sum(array_map(fn ($r) => (float) ($r[$c[1]] ?? 0), $plain)) : ($i === 1 ? $label : null);
        }

        return $t;
    }

    // ------------------------------------------------------------------------------------------ 1. RNG Budget
    public function rngBudget(Request $request): Response
    {
        $u = $request->user();
        abort_unless($u->isRange() || $u->isDivision(), 403);
        $fy = CurrentFinancialYear::id();
        $ranges = $u->isDivision() ? $this->ranges($u) : collect([$u]);
        $rangeId = $u->isRange() ? $u->id : (int) ($request->query('range_id') ?: $ranges->first()?->id);
        abort_unless($ranges->contains('id', $rangeId), 403);

        $allot = DB::table('allotments_to_range')->where('financial_year_id', $fy)->where('range_id', $rangeId)->groupBy('budget_code_id')->selectRaw('budget_code_id, SUM(amount) amt, SUM(target) tgt')->get()->keyBy('budget_code_id');
        $vou = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->where('v.range_id', $rangeId)->groupBy('v.budget_code')->selectRaw('v.budget_code, '.VoucherBuckets::selects())->get()->keyBy('budget_code');
        $schemes = BudgetCode::query()->whereNotNull('scheme')->distinct()->orderBy('scheme')->pluck('scheme');
        $modes = BudgetCode::query()->whereNotNull('payment_mode')->distinct()->orderBy('payment_mode')->pluck('payment_mode');
        $scheme = $request->query('scheme');
        $mode = $request->query('payment_mode');

        $rows = [];
        $n = 0;
        foreach (BudgetCode::query()->get()->sortBy('budget_code', SORT_NATURAL) as $b) {
            if (($scheme && $scheme !== 'ALL' && $b->scheme !== $scheme) || ($mode && $mode !== 'ALL' && $b->payment_mode !== $mode)) {
                continue;
            }
            $a = $allot[$b->id] ?? null;
            $v = $vou[$b->budget_code] ?? null;
            $amt = (float) ($a->amt ?? 0);
            $entered = (float) ($v->entered ?? 0);
            if (abs($amt) < 0.005 && abs($entered) < 0.005) {
                continue;
            }
            $rows[] = ['sr' => ++$n, 'code' => $b->budget_code, 'head' => $b->operating_head, 'scheme' => $b->scheme, 'item' => $b->item, 'model' => $b->model, 'rate' => (float) $b->rate, 'target' => (float) ($a->tgt ?? 0),
                'allot' => $amt, 'entered' => $entered, 'exp' => (float) ($v->approved ?? 0), 'at_range' => (float) ($v->at_range ?? 0), 'at_division' => (float) ($v->at_division ?? 0), 'rng_advice' => (float) ($v->rng_advice ?? 0),
                'remaining' => $amt - $entered, 'pct' => $this->pct($entered, $amt)];
        }
        $columns = [['Sr', 'sr', 'number'], ['Budget Code', 'code'], ['Operating Head', 'head'], ['Scheme', 'scheme'], ['Item', 'item'], ['Model', 'model'], ['Rate', 'rate', 'money'], ['Phys. Target', 'target', 'number'], ['Allotment', 'allot', 'money'],
            ['Total Data Entered', 'entered', 'money'], ['Expenditure', 'exp', 'money'], ['Pending At Range', 'at_range', 'money'], ['Pending At Division', 'at_division', 'money'], ['Pending At RNG & Advice Passed', 'rng_advice', 'money'],
            ['Remaining Allot.', 'remaining', 'money'], ['Data Entered %', 'pct', 'pct', 'bar']];
        $t = $this->totalRow($rows, $columns, ['target', 'allot', 'entered', 'exp', 'at_range', 'at_division', 'rng_advice', 'remaining']);
        $t['pct'] = $this->pct($t['entered'], $t['allot']);
        $rows[] = $t;
        $name = $ranges->firstWhere('id', $rangeId)?->name;

        return $this->respond($request, [
            'title' => 'RNG Budget', 'filename' => 'RNGBudget_'.$name,
            'definition' => 'Allotment given to the range per budget code against what the range has entered and what has happened to it. Data entered = payable of non-rejected vouchers; expenditure = treasury-approved; pending at range = not received by the Division and no advice; pending at Division = received, no advice; pending at RNG & advice passed = advice exists but the Division has not marked it received; remaining = allotment - data entered.',
            'filters' => array_values(array_filter([
                $u->isDivision() ? ['name' => 'range_id', 'label' => 'Range', 'type' => 'select', 'options' => $ranges->pluck('name', 'id')->all(), 'default' => $rangeId] : null,
                ['name' => 'scheme', 'label' => 'Scheme', 'type' => 'select', 'options' => ['ALL' => 'All'] + $schemes->combine($schemes)->all()],
                ['name' => 'payment_mode', 'label' => 'Payment mode', 'type' => 'select', 'options' => ['ALL' => 'All'] + $modes->combine($modes)->all()],
            ])),
            'kpis' => [['Total Allotment', $t['allot'], 'money'], ['Total Data Entered', $t['entered'], 'money'], ['Expenditure Booked', $t['exp'], 'money'], ['Pending at Range', $t['at_range'], 'money'], ['Pending at Division', $t['at_division'], 'money'],
                ['Pending at RNG & Advice Passed', $t['rng_advice'], 'money'], ['Remaining Allotment', $t['remaining'], 'money'], ['% Data Entered of Allotment', $t['pct'], 'pct'], ['% Expenditure of Allotment', $this->pct($t['exp'], $t['allot']), 'pct']],
            'columns' => $columns, 'rows' => $rows, 'filterLines' => ["Range: $name", 'Scheme: '.($scheme ?: 'All'), 'Payment mode: '.($mode ?: 'All')],
        ]);
    }

    // ------------------------------------------------------------------------------------------ 2. LC Sheet
    public function lcSheet(Request $request): Response
    {
        $this->division($request);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $pCond = ExpenditureReport::approvedSql('v', $fy, $month, 'before');
        $cCond = ExpenditureReport::approvedSql('v', $fy, $month, 'in');

        $allot = [];
        foreach (ExpenditureReport::codeRows($fy, $month) as $r) {
            $allot[$r->scheme.'|'.$r->object_class] = ($allot[$r->scheme.'|'.$r->object_class] ?? 0) + $r->allotment;
        }
        $lc = [];
        foreach (ExpenditureReport::released($fy, $month) as $scheme => $byClass) {
            foreach ($byClass as $class => $amt) {
                $lc[$scheme.'|'.$class] = $amt;
            }
        }
        $vou = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->groupBy('v.scheme', 'v.class')
            ->selectRaw('v.scheme, v.class, '.VoucherBuckets::selects().', '.VoucherBuckets::sum($pCond, 'p_exp').', '.VoucherBuckets::sum($cCond, 'c_exp'))->get()->keyBy(fn ($r) => $r->scheme.'|'.$r->class);

        $keys = array_unique(array_merge(array_keys($allot), array_keys($lc), $vou->keys()->all()));
        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
        $rows = [];
        $n = 0;
        foreach ($keys as $k) {
            [$scheme, $class] = array_pad(explode('|', $k, 2), 2, '');
            if ($scheme === '') {
                continue;
            }
            $v = $vou[$k] ?? null;
            $a = (float) ($allot[$k] ?? 0);
            $p = (float) ($v->p_exp ?? 0);
            $c = (float) ($v->c_exp ?? 0);
            $tot = $p + $c;
            $rng = (float) ($v->at_range ?? 0);
            $div = (float) ($v->at_division ?? 0);
            $tr = (float) ($v->at_treasury ?? 0);
            $issued = (float) ($lc[$k] ?? 0);
            $inHand = $issued - $tot - $tr;
            $entered = (float) ($v->entered ?? 0);
            if (max(abs($a), abs($issued), abs($tot), abs($rng), abs($div), abs($tr), abs($entered)) < 0.005) {
                continue;
            }
            $rows[] = ['sr' => ++$n, 'scheme' => $scheme, 'class' => $class, 'allot' => $a, 'p' => $p, 'c' => $c, 'total' => $tot, 'rng' => $rng, 'div' => $div, 'treasury' => $tr,
                'div_max' => max(0.0, min($div, $inHand)), 'rng_div' => $rng + $div, 'rng_div_max' => max(0.0, min($rng + $div, $inHand)), 'planning' => $a - $tot - $rng - $div - $tr,
                'pct_lc' => $this->pct($tot, $issued), 'pct_allot' => $this->pct($tot, $a), 'pct_entered' => $this->pct($entered, $a), 'in_hand' => $inHand, 'issued' => $issued, 'pending_lc' => $a - $issued, 'entered' => $entered];
        }
        $columns = [['Sr', 'sr', 'number'], ['Scheme', 'scheme'], ['Object Class', 'class'], ['Allotment', 'allot', 'money'], ['P_Exp', 'p', 'money'], ['C_Exp', 'c', 'money'], ['Total_Exp', 'total', 'money'], ['Pending at RNG', 'rng', 'money'],
            ['Pending at Divi', 'div', 'money'], ['Pending at Treasury', 'treasury', 'money'], ['Divi can Max. Pay', 'div_max', 'money'], ['Pending at RNG + Divi', 'rng_div', 'money'], ['RNG + Divi can Max. Pay', 'rng_div_max', 'money'],
            ['Pending Planning', 'planning', 'money'], ['Exp. of LC (%)', 'pct_lc', 'pct'], ['Exp. of Allot. (%)', 'pct_allot', 'pct'], ['Data Entered of Allot. (%)', 'pct_entered', 'pct'], ['LC in Hand', 'in_hand', 'money'], ['LC_Issued', 'issued', 'money'], ['Pending LC', 'pending_lc', 'money']];
        $t = $this->totalRow($rows, $columns, ['allot', 'p', 'c', 'total', 'rng', 'div', 'treasury', 'div_max', 'rng_div', 'rng_div_max', 'planning', 'in_hand', 'issued', 'pending_lc', 'entered']);
        $t['entered'] = array_sum(array_column($rows, 'entered'));
        $t += ['pct_lc' => $this->pct($t['total'], $t['issued']), 'pct_allot' => $this->pct($t['total'], $t['allot']), 'pct_entered' => $this->pct($t['entered'], $t['allot'])];
        $rows[] = $t;

        return $this->respond($request, [
            'title' => 'LC Sheet', 'filename' => 'LCSheet_'.$month,
            'definition' => 'One row per scheme and object class for the month. Allotment as in the Summary report (latest Circle entry up to month-end); P_Exp / C_Exp = treasury-approved payable before / in the month; pending at RNG / Divi / Treasury as in the RNG Budget (treasury = in an advice and not approved); L.C. issued up to month-end; LC in hand = LC issued - total expenditure - pending at treasury; Pending planning = allotment - total exp - pending at RNG, Divi and Treasury; Pending LC = allotment - LC issued. Pending figures are the position today.',
            'filters' => [['name' => 'month', 'label' => 'Month', 'type' => 'select', 'options' => $this->monthOptions(), 'default' => $month]],
            'kpis' => [['Total Allotment', $t['allot'], 'money'], ['Exp. up to Last Month', $t['p'], 'money'], ['Exp. of Current Month', $t['c'], 'money'], ['Total Exp.', $t['total'], 'money'], ['Pending at RNG', $t['rng'], 'money'], ['Pending at Divi', $t['div'], 'money'],
                ['Pending at Treasury', $t['treasury'], 'money'], ['LC in Hand', $t['in_hand'], 'money'], ['LC Issued', $t['issued'], 'money'], ['Pending LC', $t['pending_lc'], 'money'], ['% Exp of LC', $t['pct_lc'], 'pct'], ['% Exp of Allotment', $t['pct_allot'], 'pct'], ['% Data Entered of Allotment', $t['pct_entered'], 'pct']],
            'columns' => $columns, 'rows' => $rows, 'filterLines' => ["Month: $month"],
        ]);
    }

    // ------------------------------------------------------------------------------------------ 3. Summary (monthly Circle requirement)
    public function summary(Request $request): Response
    {
        $this->division($request);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $mode = $request->query('payment_mode', 'ALL');
        $wing = $request->query('wing', 'ALL');
        $codes = collect(ExpenditureReport::codeRows($fy, $month))->filter(fn ($r) => ($mode === 'ALL' || $r->payment_mode === $mode) && ($wing === 'ALL' || $r->wing === $wing));

        $vou = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->groupBy('v.budget_code')->selectRaw('v.budget_code, '.VoucherBuckets::selects())->get()->keyBy('budget_code');
        $ent = DB::table('summary_entries')->where('financial_year_id', $fy)->where('report_month', $month)->get()->keyBy('budget_code');
        $lcAll = ExpenditureReport::released($fy, $month);

        $groups = [];
        foreach ($codes as $r) {
            $k = $r->operating_head.'|'.$r->scheme.'|'.$r->object_class;
            $groups[$k] ??= ['head' => $r->operating_head, 'scheme' => $r->scheme, 'class' => $r->object_class, 'allot' => 0.0, 'p' => 0.0, 'c' => 0.0, 'pend' => 0.0, 'chg_p' => 0.0, 'chg_r' => 0.0, 'remarks' => []];
            $groups[$k]['allot'] += $r->allotment;
            $groups[$k]['p'] += $r->p_exp;
            $groups[$k]['c'] += $r->c_exp;
            if ($v = $vou[$r->budget_code] ?? null) {
                $groups[$k]['pend'] += (float) $v->at_range + (float) $v->at_division + (float) $v->at_treasury;
            }
            if ($e = $ent[$r->budget_code] ?? null) {
                $groups[$k]['chg_p'] += (float) $e->change_in_pending_vouchers;
                $groups[$k]['chg_r'] += (float) $e->change_in_requirement;
                if ($e->remarks) {
                    $groups[$k]['remarks'][] = $r->budget_code.': '.$e->remarks;
                }
            }
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);

        $columns = [['Sr', 'sr', 'number'], ['Operating Head', 'head'], ['Scheme', 'scheme'], ['Object Class', 'class'], ['Allotment', 'allot', 'money'], ['LC Issued', 'lc', 'money'], ['Exp. up to Last Month', 'p', 'money'], ['Exp. During Month', 'c', 'money'],
            ['Total Exp.', 'total', 'money'], ['System Pending Vouchers', 'pend', 'money'], ['Change in Pending Vouchers', 'chg_p', 'money'], ['Net Pending Vouchers', 'net', 'money'], ['Change in Requirement', 'chg_r', 'money'],
            ['Total Requirement', 'req', 'money'], ['Balance LC', 'bal', 'money'], ['Additional LC Required', 'extra', 'money'], ['Remarks', 'remarks']];
        $sumKeys = ['allot', 'lc', 'p', 'c', 'total', 'pend', 'chg_p', 'net', 'chg_r', 'req', 'bal', 'extra'];
        $rows = [];
        $n = 0;
        $sub = null;
        $closeSub = function () use (&$sub, &$rows) {
            if ($sub !== null) {
                $sub['_class'] = 'subtotal-row';
                $sub['head'] = 'Total '.$sub['head'];
                $rows[] = $sub;
                $sub = null;
            }
        };
        $curHead = null;
        foreach ($groups as $g) {
            $lc = (float) ($lcAll[$g['scheme']][$g['class']] ?? 0);
            $tot = $g['p'] + $g['c'];
            $net = $g['pend'] + $g['chg_p'];
            $req = $net + $g['chg_r'];
            $bal = $lc - $tot;
            $row = ['sr' => ++$n, 'head' => $g['head'], 'scheme' => $g['scheme'], 'class' => $g['class'], 'allot' => $g['allot'], 'lc' => $lc, 'p' => $g['p'], 'c' => $g['c'], 'total' => $tot, 'pend' => $g['pend'], 'chg_p' => $g['chg_p'], 'net' => $net,
                'chg_r' => $g['chg_r'], 'req' => $req, 'bal' => $bal, 'extra' => max(0.0, $req - $bal), 'remarks' => implode('; ', $g['remarks'])];
            if ($curHead !== $g['head']) {
                $closeSub();
                $curHead = $g['head'];
                $sub = array_fill_keys($sumKeys, 0.0) + ['head' => $g['head'], 'sr' => null, 'scheme' => null, 'class' => null, 'remarks' => null];
            }
            foreach ($sumKeys as $key) {
                $sub[$key] += $row[$key];
            }
            $rows[] = $row;
        }
        $closeSub();
        $t = $this->totalRow($rows, $columns, $sumKeys, 'Grand total');
        $rows[] = $t;
        $wings = BudgetCode::query()->whereNotNull('wing')->distinct()->orderBy('wing')->pluck('wing');

        return $this->respond($request, [
            'title' => 'Summary (monthly Circle requirement)', 'filename' => 'CircleSummary_'.$month,
            'definition' => 'By operating head, scheme and object class for the month. System pending = pending at range + at Division + at treasury. Net pending = system pending + change in pending vouchers; total requirement = net pending + change in requirement; balance LC = LC issued - total expenditure; additional LC required = max(0, total requirement - balance LC). The two "change" figures and the remarks are typed per budget code on the Summary entries page.',
            'filters' => [['name' => 'month', 'label' => 'Report month', 'type' => 'select', 'options' => $this->monthOptions(), 'default' => $month],
                ['name' => 'payment_mode', 'label' => 'Payment mode', 'type' => 'select', 'options' => ['ALL' => 'All', 'IFMS' => 'IFMS', 'SNA' => 'SNA', 'PFMS' => 'PFMS']],
                ['name' => 'wing', 'label' => 'Wing', 'type' => 'select', 'options' => ['ALL' => 'All'] + $wings->combine($wings)->all()]],
            'links' => [['Summary entries (changes / remarks)', route('reports.summary.entries', ['month' => $month])]],
            'columns' => $columns, 'rows' => $rows, 'filterLines' => ['Report year: '.CurrentFinancialYear::model()->code, "Month: $month", "Payment mode: $mode", "Wing: $wing"],
        ]);
    }

    public function summaryEntries(Request $request)
    {
        $this->division($request);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $codes = BudgetCode::query()->whereNotNull('scheme')->get()->sortBy('budget_code', SORT_NATURAL)->values();
        $ent = DB::table('summary_entries')->where('financial_year_id', $fy)->where('report_month', $month)->get()->keyBy('budget_code');

        return view('admin.reports.summary-entries', ['codes' => $codes, 'ent' => $ent, 'month' => $month, 'months' => $this->monthOptions()]);
    }

    public function saveSummaryEntries(Request $request): RedirectResponse
    {
        $this->division($request);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $d = $request->validate(['rows' => ['array'], 'rows.*.change_in_pending_vouchers' => ['nullable', 'numeric'], 'rows.*.change_in_requirement' => ['nullable', 'numeric'], 'rows.*.remarks' => ['nullable', 'string', 'max:1000']]);
        $valid = BudgetCode::query()->pluck('budget_code')->flip();
        DB::transaction(function () use ($d, $fy, $month, $valid) {
            foreach ($d['rows'] ?? [] as $code => $r) {
                if (! isset($valid[$code])) {
                    continue;
                }
                $p = (float) ($r['change_in_pending_vouchers'] ?? 0);
                $q = (float) ($r['change_in_requirement'] ?? 0);
                $rem = trim((string) ($r['remarks'] ?? ''));
                $key = ['financial_year_id' => $fy, 'budget_code' => $code, 'report_month' => $month];
                if ($p == 0.0 && $q == 0.0 && $rem === '') {
                    DB::table('summary_entries')->where($key)->delete();
                } else {
                    DB::table('summary_entries')->updateOrInsert($key, ['change_in_pending_vouchers' => $p, 'change_in_requirement' => $q, 'remarks' => $rem ?: null, 'updated_at' => now(), 'created_at' => now()]);
                }
            }
        });

        return redirect()->route('reports.summary.entries', ['month' => $month])->with('status', "Summary entries for $month saved.");
    }

    // ------------------------------------------------------------------------------------------ 4. Unit Register (matrix: budget codes x ranges)
    public function unitRegister(Request $request): Response
    {
        $div = $this->division($request);
        $fy = CurrentFinancialYear::id();
        $ranges = $this->ranges($div);
        $metric = in_array($request->query('metric'), ['expenditure', 'entered', 'allotment'], true) ? $request->query('metric') : 'expenditure';
        $from = in_array($request->query('from'), ExpenditureReport::MONTHS, true) ? $request->query('from') : 'Apr';
        $to = in_array($request->query('to'), ExpenditureReport::MONTHS, true) ? $request->query('to') : $this->month($request);
        $names = ExpenditureReport::MONTHS;
        $fi = array_search($from, $names, true);
        $ti = array_search($to, $names, true);
        if ($ti < $fi) {
            [$fi, $ti] = [$ti, $fi];
        }
        $window = array_slice($names, $fi, $ti - $fi + 1);
        $start = ExpenditureReport::window($fy, $names[$fi])['start'];
        $end = ExpenditureReport::window($fy, $names[$ti])['end'];

        $all = BudgetCode::query()->get();
        $codes = $all->sortBy('budget_code', SORT_NATURAL)->values();
        foreach (['wing', 'operating_head', 'scheme', 'budget_code', 'model'] as $col) {
            $chosen = array_values(array_filter((array) $request->query($col, []), fn ($x) => $x !== '' && $x !== null));
            if ($chosen) {
                $codes = $codes->filter(fn ($b) => in_array((string) $b->{$col}, $chosen, true))->values();
            }
        }

        $cell = [];
        if ($metric === 'allotment') {
            foreach (DB::table('allotments_to_range as a')->join('budget_codes as b', 'b.id', '=', 'a.budget_code_id')->where('a.financial_year_id', $fy)->groupBy('b.budget_code', 'a.range_id')->selectRaw('b.budget_code, a.range_id, SUM(a.amount) amt')->get() as $r) {
                $cell[$r->budget_code][$r->range_id] = (float) $r->amt;
            }
        } else {
            $q = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->groupBy('v.budget_code', 'v.range_id')->selectRaw('v.budget_code, v.range_id, SUM(v.payable_total_amount) amt');
            if ($metric === 'entered') {
                $q->whereRaw(VoucherBuckets::entered())->whereIn('v.entry_month', $window);
            } else {
                $list = "'".implode("','", $window)."'";
                $q->whereRaw("v.treasury_status = 'Approved' AND ((v.treasury_approval_date BETWEEN '$start' AND '$end') OR (v.treasury_approval_date IS NULL AND v.treasury_approval_month IN ($list)))");
            }
            foreach ($q->get() as $r) {
                $cell[$r->budget_code][$r->range_id] = (float) $r->amt;
            }
        }

        $wing = $request->boolean('show_wing');
        $columns = array_merge([['Sr', 'sr', 'number']], $wing ? [['Wing', 'wing']] : [], [['Budget Code', 'code'], ['Operating Head', 'head'], ['Scheme', 'scheme'], ['Object Class', 'class'], ['Model', 'model']]);
        foreach ($ranges as $r) {
            $columns[] = [$r->name, 'r'.$r->id, 'money'];
        }
        $columns[] = ['Row Total', 'total', 'money'];
        $rows = [];
        $n = 0;
        foreach ($codes as $b) {
            $line = ['sr' => 0, 'wing' => $b->wing, 'code' => $b->budget_code, 'head' => $b->operating_head, 'scheme' => $b->scheme, 'class' => $b->object_class, 'model' => $b->model, 'total' => 0.0];
            foreach ($ranges as $r) {
                $v = (float) ($cell[$b->budget_code][$r->id] ?? 0);
                $line['r'.$r->id] = $v;
                $line['total'] += $v;
            }
            if (abs($line['total']) > 0.004) {
                $line['sr'] = ++$n;
                $rows[] = $line;
            }
        }
        $totalRow = $this->totalRow($rows, $columns, array_merge(array_map(fn ($r) => 'r'.$r->id, $ranges->all()), ['total']), 'Total');
        if ($wing) {
            $totalRow['wing'] = null;
            $totalRow['code'] = 'Total';
        }
        $rows[] = $totalRow;

        $title = 'Unit Register';
        $opt = fn (string $col) => $all->pluck($col)->filter()->unique()->sort()->mapWithKeys(fn ($x) => [$x => $x])->all();
        $metricLabels = ['expenditure' => 'Expenditure booked', 'entered' => 'Data entered', 'allotment' => 'Allotment'];
        $filters = [['name' => 'metric', 'label' => 'Metric', 'type' => 'select', 'options' => $metricLabels, 'default' => $metric]];
        if ($metric !== 'allotment') {
            $filters = array_merge($filters, [['name' => 'from', 'label' => 'From month', 'type' => 'select', 'options' => $this->monthOptions(), 'default' => $from],
                ['name' => 'to', 'label' => 'To month', 'type' => 'select', 'options' => $this->monthOptions(), 'default' => $to]]);
        }
        $filters = array_merge($filters, [['name' => 'wing', 'label' => 'Wing filter', 'type' => 'multi', 'options' => $opt('wing')], ['name' => 'operating_head', 'label' => 'Operating head', 'type' => 'multi', 'options' => $opt('operating_head')],
            ['name' => 'scheme', 'label' => 'Scheme', 'type' => 'multi', 'options' => $opt('scheme')], ['name' => 'budget_code', 'label' => 'Budget code', 'type' => 'multi', 'options' => $opt('budget_code')], ['name' => 'model', 'label' => 'Model', 'type' => 'multi', 'options' => $opt('model')],
            ['name' => 'show_wing', 'label' => 'Show Wing column', 'type' => 'check']]);

        $filterLines = ['Metric: '.$metricLabels[$metric]];
        if ($metric !== 'allotment') {
            $filterLines[] = "Months: $from to $to";
        }
        foreach (['wing' => 'Wing', 'operating_head' => 'Operating head', 'scheme' => 'Scheme', 'budget_code' => 'Budget code', 'model' => 'Model'] as $key => $label) {
            $chosen = array_values(array_filter((array) $request->query($key, []), fn ($x) => $x !== '' && $x !== null));
            if ($chosen) {
                $filterLines[] = $label.': '.implode(', ', $chosen);
            }
        }
        $filterLines[] = 'Wing column: '.($wing ? 'shown' : 'hidden');
        $resultTotal = (float) $rows[count($rows) - 1]['total'];

        return $this->respond($request, [
            'title' => $title, 'filename' => str_replace(' ', '', $title).'_'.$metric,
            'definition' => 'Compare each budget code across the Division and its ranges.',
            'note' => 'Expenditure uses treasury-approved payable in the selected months. Data entered uses non-rejected vouchers entered in that period. Allotment is assigned to each unit; months do not apply.',
            'filters' => $filters, 'columns' => $columns, 'rows' => $rows, 'filterLines' => $filterLines,
            'kpis' => [['Budget codes', $n, 'number'], ['Units', $ranges->count(), 'number'], ['Measure', $metricLabels[$metric], 'text'],
                ['Period', $metric === 'allotment' ? 'Not applicable' : "$from to $to", 'text'], ['Total amount', $resultTotal, 'money']],
            'resultCount' => $n, 'resultLabel' => 'budget codes', 'emptyMessage' => 'No budget codes match these filters. Try adjusting or clearing a filter.',
            'clearUrl' => route('reports.unit-register'), 'tableClass' => 'unit-register-table',
        ]);
    }

    public function unitRegister2(Request $request): RedirectResponse
    {
        return redirect()->route('reports.unit-register', $request->query());
    }

    public function unitRegisterWing(Request $request): RedirectResponse
    {
        return redirect()->route('reports.unit-register', array_merge($request->query(), ['show_wing' => '1']));
    }

    // ------------------------------------------------------------------------------------------ Pending vouchers
    /** Every voucher that has not been approved by the treasury, with where it is stuck. */
    public function pendingVouchers(Request $request): Response
    {
        $div = $this->division($request);
        $fy = CurrentFinancialYear::id();
        $units = $this->ranges($div);
        $positions = ['range' => 'Pending at Range', 'division' => 'Pending at Division', 'treasury' => 'Pending at Treasury'];
        $pos = array_key_exists($request->query('position'), $positions) ? $request->query('position') : '';
        $cond = ['range' => VoucherBuckets::atRange(), 'division' => VoucherBuckets::atDivision(), 'treasury' => VoucherBuckets::atTreasury()];

        $q = DB::table('vouchers as v')->leftJoin('users as u', 'u.id', '=', 'v.range_id')->where('v.financial_year_id', $fy)->whereIn('v.range_id', $units->pluck('id'))
            ->whereRaw(VoucherBuckets::entered().' AND (v.treasury_status IS NULL OR v.treasury_status <> \'Approved\')')
            ->selectRaw('v.*, u.name AS unit_name');
        $rangeIds = array_values(array_intersect(array_map('intval', array_filter((array) $request->query('range_id', []), 'is_numeric')), $units->pluck('id')->all()));
        $q->when($rangeIds, fn ($w) => $w->whereIn('v.range_id', $rangeIds));
        foreach (['entry_type', 'scheme'] as $col) {
            $chosen = array_values(array_filter((array) $request->query($col, []), fn ($x) => $x !== '' && $x !== null));
            $q->when($chosen, fn ($w) => $w->whereIn("v.$col", $chosen));
        }
        $q->when($pos, fn ($w) => $w->whereRaw($cond[$pos]));
        $q->orderBy('v.range_id')->orderBy('v.entry_type')->orderBy('v.serial_number');

        $today = now()->startOfDay();
        $rows = [];
        $n = 0;
        $tot = ['payable' => 0.0, 'net' => 0.0];
        foreach ($q->get() as $v) {
            $where = $v->advice_no ? $positions['treasury'] : ($v->received_at_division === 'Received' ? $positions['division'] : $positions['range']);
            $billed = $v->bill_date ? \Illuminate\Support\Carbon::parse($v->bill_date) : null;
            $rows[] = ['sr' => ++$n, 'range' => $v->range_id === $div->id ? 'Division' : $v->unit_name, 'type' => $v->entry_type, 'vsr' => $v->serial_number, 'month' => $v->entry_month, 'code' => $v->budget_code, 'scheme' => $v->scheme, 'party' => $v->party_name ?: $v->bene_full_name,
                'bill' => trim(($v->bill_no ?: '').($billed ? ' / '.$billed->format('d-m-Y') : '')), 'payable' => (float) $v->payable_total_amount, 'net' => (float) $v->net_amount, 'where' => $where, 'advice' => $v->advice_no, 'received' => $v->received_at_division === 'Received' ? 'Yes' : 'No',
                'treasury' => $v->treasury_status ?: ($v->advice_no ? 'Pending' : ''), 'days' => $billed ? (int) $billed->diffInDays($today) : null];
            $tot['payable'] += (float) $v->payable_total_amount;
            $tot['net'] += (float) $v->net_amount;
        }
        $columns = [['Sr', 'sr', 'number'], ['Range', 'range'], ['Entry type', 'type'], ['Voucher Sr.', 'vsr', 'number'], ['Month', 'month'], ['Budget code', 'code'], ['Scheme', 'scheme'], ['Party / beneficiary', 'party'], ['Bill no. / date', 'bill'],
            ['Payable', 'payable', 'money'], ['Net', 'net', 'money'], ['Where it is', 'where'], ['Advice no.', 'advice', 'number'], ['Received', 'received'], ['Treasury', 'treasury'], ['Days since bill', 'days', 'number']];
        $rows[] = ['_class' => 'grand-total-row', 'sr' => null, 'range' => 'Total', 'type' => null, 'vsr' => null, 'month' => null, 'code' => null, 'scheme' => null, 'party' => count($rows).' vouchers', 'bill' => null, 'payable' => $tot['payable'], 'net' => $tot['net'],
            'where' => null, 'advice' => null, 'received' => null, 'treasury' => null, 'days' => null];

        $opt = fn (string $col) => DB::table('vouchers')->where('financial_year_id', $fy)->whereIn('range_id', $units->pluck('id'))->whereNotNull($col)->where($col, '<>', '')->distinct()->orderBy($col)->pluck($col, $col)->all();
        $filters = [['name' => 'position', 'label' => 'Where it is', 'type' => 'select', 'options' => ['' => 'All pending'] + $positions, 'default' => $pos],
            ['name' => 'range_id', 'label' => 'Range', 'type' => 'multi', 'options' => $units->pluck('name', 'id')->all()], ['name' => 'entry_type', 'label' => 'Entry type', 'type' => 'multi', 'options' => $opt('entry_type')], ['name' => 'scheme', 'label' => 'Scheme', 'type' => 'multi', 'options' => $opt('scheme')]];

        return $this->respond($request, ['title' => 'Pending Vouchers', 'filename' => 'PendingVouchers',
            'definition' => 'Every non-rejected voucher the treasury has not approved yet, and where it is waiting: at the range (not received by the Division), at the Division (received, no advice yet), or at the treasury (in an advice, not approved - including those the treasury returned with a query).',
            'filters' => $filters, 'columns' => $columns, 'rows' => $rows, 'filterLines' => array_filter(['Where it is: '.($pos ? $positions[$pos] : 'All pending')]),
            'kpis' => [['Vouchers', count($rows) - 1, 'num'], ['Payable', $tot['payable'], 'money'], ['Net', $tot['net'], 'money']]]);
    }

    // ------------------------------------------------------------------------------------------ Rejected vouchers
    /** Vouchers rejected between two dates (both included), for the Division's ranges. */
    public function rejectedVouchers(Request $request): Response
    {
        $div = $this->division($request);
        $units = $this->ranges($div);
        $valid = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false ? $d : null;
        $from = $valid($request->query('from')) ?? now()->startOfMonth()->toDateString();
        $to = $valid($request->query('to')) ?? now()->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $q = DB::table('vouchers as v')->leftJoin('users as u', 'u.id', '=', 'v.range_id')->whereIn('v.range_id', $units->pluck('id'))
            ->whereNotNull('v.rejected_reason')->whereBetween('v.rejection_date', [$from, $to])->selectRaw('v.*, u.name AS unit_name');
        $rangeIds = array_values(array_intersect(array_map('intval', array_filter((array) $request->query('range_id', []), 'is_numeric')), $units->pluck('id')->all()));
        $q->when($rangeIds, fn ($w) => $w->whereIn('v.range_id', $rangeIds));
        $q->orderBy('v.rejection_date')->orderBy('v.range_id')->orderBy('v.serial_number');

        $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d-m-Y') : null;
        $rows = [];
        $tot = ['payable' => 0.0, 'net' => 0.0];
        foreach ($q->get() as $v) {
            $rows[] = ['sr' => count($rows) + 1, 'rejected_on' => $fmt($v->rejection_date), 'range' => $v->range_id === $div->id ? 'Division' : $v->unit_name, 'type' => $v->entry_type, 'vsr' => $v->serial_number, 'month' => $v->entry_month,
                'code' => $v->budget_code, 'scheme' => $v->scheme, 'party' => $v->party_name ?: $v->bene_full_name, 'bill' => trim(($v->bill_no ?: '').($v->bill_date ? ' / '.$fmt($v->bill_date) : '')),
                'payable' => (float) $v->payable_total_amount, 'net' => (float) $v->net_amount, 'reason' => $v->rejected_reason, 'unique' => $v->unique_code];
            $tot['payable'] += (float) $v->payable_total_amount;
            $tot['net'] += (float) $v->net_amount;
        }
        $columns = [['Sr', 'sr', 'number'], ['Rejected on', 'rejected_on'], ['Range', 'range'], ['Entry type', 'type'], ['Voucher Sr.', 'vsr', 'number'], ['Month', 'month'], ['Budget code', 'code'], ['Scheme', 'scheme'],
            ['Party / beneficiary', 'party'], ['Bill no. / date', 'bill'], ['Payable', 'payable', 'money'], ['Net', 'net', 'money'], ['Reason for rejection', 'reason'], ['Voucher code', 'unique']];
        $rows[] = ['_class' => 'grand-total-row', 'sr' => null, 'rejected_on' => null, 'range' => 'Total', 'type' => null, 'vsr' => null, 'month' => null, 'code' => null, 'scheme' => null, 'party' => (count($rows)).' vouchers',
            'bill' => null, 'payable' => $tot['payable'], 'net' => $tot['net'], 'reason' => null, 'unique' => null];

        $filters = [['name' => 'from', 'label' => 'From date', 'type' => 'date', 'default' => $from], ['name' => 'to', 'label' => 'To date', 'type' => 'date', 'default' => $to],
            ['name' => 'range_id', 'label' => 'Range', 'type' => 'multi', 'options' => $units->pluck('name', 'id')->all()]];

        return $this->respond($request, ['title' => 'Rejected Vouchers Report', 'filename' => 'RejectedVouchers',
            'definition' => 'Vouchers rejected (by the ACF) on or between the From and To dates, both included, with the reason. Download as PDF or Excel from the buttons.',
            'filters' => $filters, 'columns' => $columns, 'rows' => $rows, 'filterLines' => ['Rejected from '.$fmt($from).' to '.$fmt($to)],
            'kpis' => [['Rejected vouchers', count($rows) - 1, 'num'], ['Payable', $tot['payable'], 'money'], ['Net', $tot['net'], 'money']]]);
    }

    // ------------------------------------------------------------------------------------------ ModelWise 2.0
    /** Allotment and treasury-approved expenditure by scheme + model, with multi-select filters, an expenditure-% range and a Pending-only switch. */
    public function modelWise2(Request $request): Response
    {
        $div = $this->division($request);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $units = $this->ranges($div);
        $pick = fn (string $k) => array_values(array_filter((array) $request->query($k, []), fn ($x) => $x !== '' && $x !== null));
        $schemes = $pick('scheme');
        $models = $pick('model');
        $rangeIds = array_values(array_intersect(array_map('intval', array_filter($pick('range_id'), 'is_numeric')), $units->pluck('id')->all()));
        $pendingOnly = $request->boolean('pending');
        $minPct = is_numeric($request->query('min_pct')) ? (float) $request->query('min_pct') : null;
        $maxPct = is_numeric($request->query('max_pct')) ? (float) $request->query('max_pct') : null;

        $codes = collect(ExpenditureReport::codeRows($fy, $month));
        $schemeOptions = $codes->pluck('scheme')->filter()->unique()->sort()->mapWithKeys(fn ($x) => [$x => $x])->all();
        $modelOptions = $codes->pluck('model')->filter()->unique()->sort()->mapWithKeys(fn ($x) => [$x => $x])->all();
        $codes = $codes->filter(fn ($r) => (! $schemes || in_array($r->scheme, $schemes, true)) && (! $models || in_array((string) $r->model, $models, true)));

        // with a range chosen, allotment is what was distributed to those ranges and expenditure is theirs; otherwise the Circle allotment and the whole division
        $scope = $rangeIds ?: $units->pluck('id')->all();
        $exp = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->where('v.treasury_status', 'Approved')->whereIn('v.range_id', $scope)->groupBy('v.budget_code')
            ->selectRaw('v.budget_code, SUM(CASE WHEN '.ExpenditureReport::approvedSql('v', $fy, $month, 'before').' THEN v.payable_total_amount ELSE 0 END) AS p, SUM(CASE WHEN '.ExpenditureReport::approvedSql('v', $fy, $month, 'in').' THEN v.payable_total_amount ELSE 0 END) AS c')
            ->get()->keyBy('budget_code');
        $dist = $rangeIds ? DB::table('allotments_to_range as a')->join('budget_codes as b', 'b.id', '=', 'a.budget_code_id')->where('a.financial_year_id', $fy)->whereIn('a.range_id', $rangeIds)->groupBy('b.budget_code')->selectRaw('b.budget_code, SUM(a.amount) AS amt')->pluck('amt', 'budget_code') : collect();

        $by = [];
        foreach ($codes as $r) {
            $k = $r->scheme.'|'.($r->model ?: '');
            $by[$k] ??= ['scheme' => $r->scheme, 'model' => $r->model ?: '(no model)', 'allot' => 0.0, 'p' => 0.0, 'c' => 0.0];
            $by[$k]['allot'] += $rangeIds ? (float) ($dist[$r->budget_code] ?? 0) : $r->allotment;
            $by[$k]['p'] += (float) ($exp[$r->budget_code]->p ?? 0);
            $by[$k]['c'] += (float) ($exp[$r->budget_code]->c ?? 0);
        }
        $rows = [];
        $n = 0;
        foreach ($by as $b) {
            $b['total'] = $b['p'] + $b['c'];
            $b['pending'] = $b['allot'] - $b['total'];
            $b['pct'] = $this->pct($b['total'], $b['allot']);
            if (abs($b['allot']) < 0.005 && abs($b['total']) < 0.005) {
                continue;
            }
            if (($pendingOnly && $b['pending'] <= 0.005) || ($minPct !== null && $b['pct'] < $minPct) || ($maxPct !== null && $b['pct'] > $maxPct)) {
                continue;
            }
            $rows[] = $b;
        }
        usort($rows, fn ($a, $b) => strnatcasecmp($a['scheme'].$a['model'], $b['scheme'].$b['model']));
        foreach ($rows as $i => $r) {
            $rows[$i] = ['sr' => ++$n] + $r;
        }
        $columns = [['Sr', 'sr', 'number'], ['Scheme', 'scheme'], ['Model', 'model'], ['Allotment', 'allot', 'money'], ['P_Exp (up to last month)', 'p', 'money'], ['C_Exp (this month)', 'c', 'money'], ['Total_Exp', 'total', 'money'],
            ['Pending (allotment - expenditure)', 'pending', 'money'], ['% Exp of Allot.', 'pct', 'pct']];
        $tot = $this->totalRow($rows, $columns, ['allot', 'p', 'c', 'total', 'pending'], 'Total');
        $tot['pct'] = $this->pct((float) $tot['total'], (float) $tot['allot']);
        $rows[] = $tot;

        $names = $units->whereIn('id', $rangeIds)->pluck('name')->implode(', ');
        $filters = [['name' => 'month', 'label' => 'Month', 'type' => 'select', 'options' => $this->monthOptions(), 'default' => $month], ['name' => 'scheme', 'label' => 'Scheme', 'type' => 'multi', 'options' => $schemeOptions],
            ['name' => 'model', 'label' => 'Model', 'type' => 'multi', 'options' => $modelOptions], ['name' => 'range_id', 'label' => 'Range', 'type' => 'multi', 'options' => $units->pluck('name', 'id')->all()],
            ['name' => 'min_pct', 'label' => 'Exp. % from', 'type' => 'number'], ['name' => 'max_pct', 'label' => 'Exp. % up to', 'type' => 'number'], ['name' => 'pending', 'label' => 'Pending only', 'type' => 'check']];

        return $this->respond($request, ['title' => 'ModelWise 2.0', 'filename' => 'ModelWise2.0_'.$month,
            'definition' => 'Allotment and treasury-approved expenditure by scheme and model for the chosen month (P_Exp up to last month, C_Exp in the month). With no range chosen the allotment is the Circle allotment up to the month-end; with ranges chosen it is what was distributed to them and the expenditure is theirs. Pending only keeps lines with allotment still unspent.',
            'filters' => $filters, 'columns' => $columns, 'rows' => $rows, 'filterLines' => array_filter(['Month: '.$month, $schemes ? 'Scheme: '.implode(', ', $schemes) : null, $models ? 'Model: '.implode(', ', $models) : null, $names ? 'Range: '.$names : 'Range: All',
                $pendingOnly ? 'Pending only' : null, $minPct !== null ? "Exp. % from $minPct" : null, $maxPct !== null ? "Exp. % up to $maxPct" : null])]);
    }
}
