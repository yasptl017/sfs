<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\OfficeProfile;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wing-wise Report: Wing -> Operating head -> Scheme -> Object class, with subtotals at every level and a grand total.
 *   Allotment = latest Circle entry dated on/before the month end      LC = L.C. issued on/before the month end (scheme + class)
 *   P_Exp / C_Exp = treasury-approved payable up to last month / in the month      Total_Exp = P_Exp + C_Exp
 *   LC in hand = LC - Total_Exp      Pending Exp = Allotment - Total_Exp      Pending LC = Allotment - LC
 *   % Exp of LC = Total_Exp / LC      % Exp of Allot = Total_Exp / Allotment
 * A scheme + class that appears under two operating heads carries its L.C. once (under the first), as L.C. is not split by head.
 */
class WingReportController extends Controller
{
    public function index(Request $request): View|Response
    {
        abort_unless($request->user()?->isDivision(), 403);
        $fy = CurrentFinancialYear::id();
        $month = in_array($request->query('month'), ExpenditureReport::MONTHS, true) ? $request->query('month') : (ExpenditureReport::latestApprovedMonth($fy) ?? 'Apr');
        $mode = in_array($request->query('payment_mode'), ['IFMS', 'SNA', 'PFMS'], true) ? $request->query('payment_mode') : 'ALL';
        $allWings = DB::table('budget_codes')->where('financial_year_id', $fy)->whereNotNull('scheme')->distinct()->orderBy('wing')->pluck('wing')->map(fn ($w) => $w ?: '(no wing)')->unique()->values()->all();
        $wings = array_values(array_intersect((array) $request->query('wing', []), $allWings));

        $built = $this->build($fy, $month, $mode, $wings);

        if (($format = ListTools::exportFormat($request)) && $format !== 'pdf') {
            $columns = [['Wing', 'wing'], ['Operating head', 'head'], ['Scheme', 'scheme'], ['Object class', 'class'], ['Allotment', 'allot', 'money'], ['L.C.', 'lc', 'money'], ['P_Exp', 'p', 'money'], ['C_Exp', 'c', 'money'],
                ['Total_Exp', 'total', 'money'], ['LC in hand', 'lc_hand', 'money'], ['Pending Exp', 'pend_exp', 'money'], ['Pending LC', 'pend_lc', 'money'], ['% Exp of LC', 'pct_lc', 'number'], ['% Exp of Allot', 'pct_allot', 'number']];
            $rows = array_map(fn ($r) => $r + ['wing' => $r['wing'] ?? '', 'head' => $r['head'] ?? '', 'scheme' => $r['scheme'] ?? '', 'class' => $r['class'] ?? ''], $built['rows']);

            return ListTools::export($format, 'Wing-wise Report', $columns, $rows, ["Month: $month (".CurrentFinancialYear::model()->code.") | Payment mode: $mode".($wings ? ' | Wings: '.implode(', ', $wings) : '')],
                'WingWise_'.$mode.'_'.$month.'_'.CurrentFinancialYear::model()->code);
        }

        return view('admin.finance.wing-report.index', $built + [
            'month' => $month, 'mode' => $mode, 'allWings' => $allWings, 'wings' => $wings, 'months' => ExpenditureReport::MONTHS, 'fy' => CurrentFinancialYear::model()->code,
            'profile' => OfficeProfile::where('user_id', $request->user()->id)->first(),
        ]);
    }

    /** @return array{rows: array<int, array>, kpi: array} */
    public function build(int $fy, string $month, string $mode, array $wings): array
    {
        $released = ExpenditureReport::released($fy, $month);
        $lcUsed = [];
        $groups = [];
        foreach (ExpenditureReport::codeRows($fy, $month, $mode) as $r) {
            $wing = $r->wing ?: '(no wing)';
            if ($wings && ! in_array($wing, $wings, true)) {
                continue;
            }
            $head = $r->operating_head ?: '-';
            $scheme = $r->scheme ?: '-';
            $class = $r->object_class ?: '-';
            $g = &$groups[$wing][$head][$scheme][$class];
            $g ??= ['allot' => 0.0, 'p' => 0.0, 'c' => 0.0];
            $g['allot'] += $r->allotment;
            $g['p'] += $r->p_exp;
            $g['c'] += $r->c_exp;
            unset($g);
        }
        $rows = [];
        $grand = $this->zero();
        ksort($groups);
        foreach ($groups as $wing => $heads) {
            $wTot = $this->zero();
            ksort($heads);
            foreach ($heads as $head => $schemes) {
                $hTot = $this->zero();
                ksort($schemes);
                foreach ($schemes as $scheme => $classes) {
                    $sTot = $this->zero();
                    ksort($classes);
                    foreach ($classes as $class => $v) {
                        $key = $scheme.'|'.$class;
                        $lc = isset($lcUsed[$key]) ? 0.0 : (float) ($released[$scheme][$class] ?? 0);
                        $lcUsed[$key] = true;
                        $line = $this->line($v['allot'], $lc, $v['p'], $v['c']);
                        $rows[] = ['kind' => 'class', 'wing' => $wing, 'head' => $head, 'scheme' => $scheme, 'class' => $class] + $line;
                        $this->add($sTot, $line);
                    }
                    $rows[] = ['kind' => 'scheme', 'label' => "Total $scheme"] + $this->line(...array_values($sTot));
                    $this->add($hTot, $sTot);
                }
                $rows[] = ['kind' => 'head', 'label' => "Total $head"] + $this->line(...array_values($hTot));
                $this->add($wTot, $hTot);
            }
            $rows[] = ['kind' => 'wing', 'label' => "Total wing $wing"] + $this->line(...array_values($wTot));
            $this->add($grand, $wTot);
        }
        $g = $this->line(...array_values($grand));
        $rows[] = ['kind' => 'grand', 'label' => 'Grand total'] + $g;

        return ['rows' => $rows, 'kpi' => $g];
    }

    private function zero(): array
    {
        return ['allot' => 0.0, 'lc' => 0.0, 'p' => 0.0, 'c' => 0.0];
    }

    private function add(array &$t, array $line): void
    {
        foreach (['allot', 'lc', 'p', 'c'] as $k) {
            $t[$k] += $line[$k];
        }
    }

    /** One report line from allotment, L.C., P_Exp and C_Exp (the argument order of zero()). */
    private function line(float $allot, float $lc, float $p, float $c = 0.0): array
    {
        // zero() order is allot, lc, p, c; class rows are built as (allot, lc, p, c) too
        $total = $p + $c;

        return ['allot' => round($allot, 2), 'lc' => round($lc, 2), 'p' => round($p, 2), 'c' => round($c, 2), 'total' => round($total, 2), 'lc_hand' => round($lc - $total, 2),
            'pend_exp' => round($allot - $total, 2), 'pend_lc' => round($allot - $lc, 2), 'pct_lc' => $lc > 0 ? round($total / $lc * 100, 1) : 0.0, 'pct_allot' => $allot > 0 ? round($total / $allot * 100, 1) : 0.0];
    }
}
