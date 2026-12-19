<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\AllotmentFromCircle;
use App\Models\AllotmentToRange;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Live reports straight from the vouchers and allotment ledgers (no copy tables). Every report is a plain table with a
 * stated definition, on screen and as Excel / CSV / print. Role scope: ranges see only their own vouchers; the allotment
 * ledgers are Division-only.
 */
class LiveReportController extends Controller
{
    /** slug => [title, definition, division-only] */
    public const REPORTS = [
        'partywise' => ['Partywise Payment', 'Every party with its vouchers of the year: bills, payable, deductions, net, and the payable already approved by the treasury.', false],
        'plotwise' => ['Plotwise Summary', 'Expenditure by plantation place (range, round, beat, place): vouchers and payable amount. Vouchers without a place are not listed.', false],
        'deadstock' => ['Dead Stock Data', 'Vouchers whose register name starts with "D" (dead stock register).', false],
        'itemwise' => ['Itemwise', 'Every line item of every voucher: code, description, quantity, rate and amount.', false],
        'workwise' => ['Workwise History', 'Line items grouped by work order (range + work order no.): items, amount and the work dates.', false],
        'carhistory' => ['Car History', 'Vouchers entered against a vehicle (chosen on the voucher), per vehicle.', false],
        'modelwise' => ['ModelWise', 'Allotment and treasury-approved expenditure by model, for the chosen month. Pending = allotment - total expenditure.', true],
        'schemerange' => ['Scheme + Range', 'For each scheme and range: allotted to the range, billed (payable of its vouchers, rejected ones excluded) and the balance.', true],
        'circlehistory' => ['Circle Allotment History', 'Every Circle allotment entry (each is a cumulative restatement); "Change" is the difference from the previous entry of the same budget code.', true],
        'rangehistory' => ['Range Allotment History', 'Every distribution (+) or reduction (-) of allotment and target to a range.', true],
    ];

    public function index(Request $request): View
    {
        $u = $request->user();
        abort_unless($u->isDivision() || $u->isRange() || $u->isAdmin(), 403);
        $fy = CurrentFinancialYear::id();
        $advices = $u->isDivision() ? Voucher::query()->forYear($fy)->whereIn('range_id', $u->unitIds())->whereNotNull('advice_no')->groupBy('advice_no')
            ->selectRaw('advice_no, MAX(advice_date) d, MAX(ifms_bill_type) t, MAX(bill_register_no) b, COUNT(*) n, SUM(payable_total_amount) p')->orderByDesc('advice_no')->limit(300)->get() : collect();
        $month = in_array($request->query('month'), ExpenditureReport::MONTHS, true) ? $request->query('month') : (ExpenditureReport::latestApprovedMonth($fy) ?? 'Apr');

        return view('admin.reports.live-index', ['reports' => collect(self::REPORTS)->filter(fn ($r) => ! $r[2] || $u->isDivision()), 'advices' => $advices, 'month' => $month,
            'adviceKinds' => StatutoryReportController::ADVICE_KINDS, 'periodKinds' => StatutoryReportController::PERIOD_KINDS]);
    }

    public function show(Request $request, string $report): View|Response
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        [$title, $definition, $divisionOnly] = self::REPORTS[$report];
        $u = $request->user();
        abort_unless($u->isDivision() || (! $divisionOnly && $u->isRange()), 403);

        [$columns, $rows, $filters, $totals] = $this->{'build'.ucfirst($report)}($request);

        if ($format = ListTools::exportFormat($request)) {
            $cols = array_map(fn ($c) => [$c[0], $c[1], $c[2] ?? 'text'], $columns);

            return ListTools::export($format, $title, $cols, $rows, $filters ?: [], str_replace(' ', '', $title).'_'.CurrentFinancialYear::model()->code);
        }

        $shown = array_slice($rows, 0, 2000);
        $sum = [];
        if ($totals) {
            foreach ($columns as $i => $c) {
                if (($c[2] ?? '') === 'money') {
                    $sum[$i] = array_sum(array_map(fn ($r) => (float) ($r[$c[1]] ?? 0), $rows));
                }
            }
        }

        return view('admin.reports.live', ['report' => $report, 'title' => $title, 'definition' => $definition, 'columns' => $columns, 'rows' => $shown, 'count' => count($rows), 'sum' => $sum, 'totals' => $totals,
            'months' => ExpenditureReport::MONTHS, 'cond' => $this->cond($request)]);
    }

    // ---------------------------------------------------------------------------------------------- vouchers
    private function vouchers(Request $request)
    {
        return Voucher::query()->visibleTo($request->user())->forYear(CurrentFinancialYear::id());
    }

    private function term(Request $request): string
    {
        return trim((string) $request->query('q'));
    }

    private function buildPartywise(Request $request): array
    {
        $q = $this->vouchers($request)->selectRaw("party_code, MAX(party_name) party_name, COUNT(*) bills, SUM(payable_total_amount) payable, SUM(total_deduction) ded, SUM(net_amount) net,
            SUM(CASE WHEN treasury_status = 'Approved' THEN payable_total_amount ELSE 0 END) approved")->groupBy('party_code')->orderBy('party_name');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('party_name', 'like', "%$t%")->orWhere('party_code', 'like', "%$t%"));
        }
        $rows = $q->get()->map(fn ($r) => (array) $r->getAttributes())->all();

        return [[['Party code', 'party_code'], ['Party', 'party_name'], ['Bills', 'bills', 'number'], ['Payable', 'payable', 'money'], ['Deductions', 'ded', 'money'], ['Net', 'net', 'money'], ['Treasury-approved payable', 'approved', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    private function buildPlotwise(Request $request): array
    {
        $q = $this->vouchers($request)->whereNotNull('place')->where('place', '<>', '')->where('place', '<>', '-')
            ->selectRaw('range_name, round, beat, place, COUNT(*) bills, MAX(area_ha) area, SUM(payable_total_amount) payable')->groupBy('range_name', 'round', 'beat', 'place')->orderBy('range_name')->orderBy('place');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('place', 'like', "%$t%")->orWhere('beat', 'like', "%$t%")->orWhere('round', 'like', "%$t%"));
        }
        $rows = $q->get()->map(fn ($r) => (array) $r->getAttributes())->all();

        return [[['Range', 'range_name'], ['Round', 'round'], ['Beat', 'beat'], ['Place', 'place'], ['Vouchers', 'bills', 'number'], ['Area (ha)', 'area', 'number'], ['Payable', 'payable', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    private function buildDeadstock(Request $request): array
    {
        $q = $this->vouchers($request)->where('register_name', 'like', 'D%')->orderBy('range_name')->orderBy('entry_type')->orderBy('serial_number');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('party_name', 'like', "%$t%")->orWhere('description', 'like', "%$t%")->orWhere('register_name', 'like', "%$t%"));
        }
        $rows = $q->get(['range_name', 'entry_type', 'serial_number', 'entry_month', 'register_name', 'register_page_no', 'party_name', 'description', 'payable_total_amount'])->map(fn ($r) => $r->getAttributes())->all();

        return [[['Range', 'range_name'], ['Type', 'entry_type'], ['Sr.', 'serial_number', 'number'], ['Month', 'entry_month'], ['Register', 'register_name'], ['Page', 'register_page_no'], ['Party', 'party_name'], ['Description', 'description'], ['Payable', 'payable_total_amount', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    private function buildItemwise(Request $request): array
    {
        $q = DB::table('voucher_items as i')->join('vouchers as v', 'v.id', '=', 'i.voucher_id')->where('v.financial_year_id', CurrentFinancialYear::id())
            ->when($request->user()->isRange(), fn ($w) => $w->where('v.range_id', $request->user()->id))
            ->when($request->user()->isDivision(), fn ($w) => $w->whereIn('v.range_id', $request->user()->unitIds()))
            ->orderBy('v.range_name')->orderBy('v.entry_type')->orderBy('v.serial_number')->orderBy('i.line_no')
            ->select('v.range_name', 'v.entry_type', 'v.serial_number', 'v.entry_month', 'v.party_name', 'i.sor_code', 'i.description', 'i.quantity', 'i.unit', 'i.rate', 'i.amount');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('i.description', 'like', "%$t%")->orWhere('i.sor_code', 'like', "%$t%")->orWhere('v.party_name', 'like', "%$t%"));
        }
        $rows = $q->limit(100000)->get()->map(fn ($r) => (array) $r)->all();

        return [[['Range', 'range_name'], ['Type', 'entry_type'], ['Sr.', 'serial_number', 'number'], ['Month', 'entry_month'], ['Party', 'party_name'], ['Code', 'sor_code'], ['Description', 'description'], ['Qty', 'quantity', 'number'], ['Unit', 'unit'], ['Rate', 'rate', 'money'], ['Amount', 'amount', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    private function buildWorkwise(Request $request): array
    {
        $q = DB::table('voucher_items as i')->join('vouchers as v', 'v.id', '=', 'i.voucher_id')->where('v.financial_year_id', CurrentFinancialYear::id())
            ->whereNotNull('i.work_order_no')->where('i.work_order_no', '<>', '')
            ->when($request->user()->isRange(), fn ($w) => $w->where('v.range_id', $request->user()->id))
            ->when($request->user()->isDivision(), fn ($w) => $w->whereIn('v.range_id', $request->user()->unitIds()))
            ->groupBy('v.range_name', 'i.work_order_no')->orderBy('v.range_name')->orderBy('i.work_order_no')
            ->selectRaw('v.range_name, i.work_order_no, MIN(i.work_order_date) order_date, MIN(i.work_start_date) start_date, MAX(i.work_end_date) end_date, COUNT(DISTINCT v.id) bills, COUNT(*) items, SUM(i.amount) amount, MAX(v.party_name) party');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('i.work_order_no', 'like', "%$t%")->orWhere('v.party_name', 'like', "%$t%")->orWhere('i.description', 'like', "%$t%"));
        }
        $rows = $q->get()->map(fn ($r) => (array) $r)->all();

        return [[['Range', 'range_name'], ['Work order no.', 'work_order_no'], ['Order date', 'order_date', 'date'], ['Start', 'start_date', 'date'], ['End', 'end_date', 'date'], ['Party', 'party'], ['Bills', 'bills', 'number'], ['Items', 'items', 'number'], ['Amount', 'amount', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    private function buildCarhistory(Request $request): array
    {
        $q = DB::table('vouchers as v')->join('vehicles', 'vehicles.id', '=', 'v.vehicle_id')->where('v.financial_year_id', CurrentFinancialYear::id())
            ->when($request->user()->isRange(), fn ($w) => $w->where('v.range_id', $request->user()->id))
            ->when($request->user()->isDivision(), fn ($w) => $w->whereIn('v.range_id', $request->user()->unitIds()))
            ->orderBy('vehicles.vehicle_no')->orderBy('v.entry_month')->orderBy('v.serial_number')
            ->select('vehicles.vehicle_no', 'vehicles.vehicle_model_name', 'vehicles.holding_officer', 'v.range_name', 'v.entry_type', 'v.serial_number', 'v.entry_month', 'v.party_name', 'v.description', 'v.payable_total_amount');
        if ($t = $this->term($request)) {
            $q->where(fn ($w) => $w->where('vehicles.vehicle_no', 'like', "%$t%")->orWhere('v.party_name', 'like', "%$t%")->orWhere('v.description', 'like', "%$t%"));
        }
        $rows = $q->get()->map(fn ($r) => (array) $r)->all();

        return [[['Vehicle no.', 'vehicle_no'], ['Model', 'vehicle_model_name'], ['Holding officer', 'holding_officer'], ['Range', 'range_name'], ['Type', 'entry_type'], ['Sr.', 'serial_number', 'number'], ['Month', 'entry_month'], ['Party', 'party_name'], ['Description', 'description'], ['Payable', 'payable_total_amount', 'money']], $rows, $t ? ['Search: '.$t] : [], true];
    }

    // ---------------------------------------------------------------------------------------------- allotments (Division)
    private function buildModelwise(Request $request): array
    {
        $fy = CurrentFinancialYear::id();
        $month = $request->query('month') ?: (ExpenditureReport::latestApprovedMonth($fy) ?? 'Apr');
        $pendingOnly = $request->boolean('pending');
        $by = [];
        foreach (ExpenditureReport::codeRows($fy, $month) as $r) {
            $k = $r->model ?: '(no model)';
            $by[$k] ??= ['model' => $k, 'allot' => 0.0, 'p' => 0.0, 'c' => 0.0];
            $by[$k]['allot'] += $r->allotment;
            $by[$k]['p'] += $r->p_exp;
            $by[$k]['c'] += $r->c_exp;
        }
        $rows = [];
        foreach ($by as $b) {
            $b['total'] = $b['p'] + $b['c'];
            $b['pending'] = $b['allot'] - $b['total'];
            if (! $pendingOnly || $b['pending'] > 0.005) {
                $rows[] = $b;
            }
        }
        usort($rows, fn ($a, $b) => strnatcasecmp($a['model'], $b['model']));

        return [[['Model', 'model'], ['Allotment', 'allot', 'money'], ['P_Exp (up to last month)', 'p', 'money'], ['C_Exp (this month)', 'c', 'money'], ['Total_Exp', 'total', 'money'], ['Pending (allotment - expenditure)', 'pending', 'money']], $rows, ["Month: $month".($pendingOnly ? ' - pending only' : '')], true];
    }

    private function buildSchemerange(Request $request): array
    {
        $fy = CurrentFinancialYear::id();
        $ranges = $request->user()->units();
        $allot = AllotmentToRange::query()->join('budget_codes as b', 'b.id', '=', 'allotments_to_range.budget_code_id')->whereIn('allotments_to_range.range_id', $ranges->pluck('id'))
            ->groupBy('b.scheme', 'allotments_to_range.range_id')->selectRaw('b.scheme, allotments_to_range.range_id rid, SUM(allotments_to_range.amount) amt')->get();
        $billed = Voucher::query()->forYear($fy)->whereIn('range_id', $ranges->pluck('id'))->whereNull('rejected_reason')->groupBy('scheme', 'range_id')->selectRaw('scheme, range_id rid, SUM(payable_total_amount) amt')->get();
        $rows = [];
        foreach ($allot as $a) {
            $rows[$a->scheme.'|'.$a->rid] = ['scheme' => $a->scheme, 'rid' => $a->rid, 'allot' => (float) $a->amt, 'billed' => 0.0];
        }
        foreach ($billed as $b) {
            $rows[$b->scheme.'|'.$b->rid] ??= ['scheme' => $b->scheme, 'rid' => $b->rid, 'allot' => 0.0, 'billed' => 0.0];
            $rows[$b->scheme.'|'.$b->rid]['billed'] = (float) $b->amt;
        }
        $names = $ranges->pluck('name', 'id');
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['scheme' => $r['scheme'], 'range' => $names[$r['rid']] ?? '', 'allot' => $r['allot'], 'billed' => $r['billed'], 'balance' => $r['allot'] - $r['billed']];
        }
        usort($out, fn ($a, $b) => [$a['scheme'], $a['range']] <=> [$b['scheme'], $b['range']]);

        return [[['Scheme', 'scheme'], ['Range', 'range'], ['Allotted to range', 'allot', 'money'], ['Billed (payable)', 'billed', 'money'], ['Balance', 'balance', 'money']], $out, [], true];
    }

    /** Date condition (before / after / between / exact) used by the history reports. @return array{0: string, 1: ?string, 2: ?string} */
    private function cond(Request $request): array
    {
        $c = in_array($request->query('cond'), ['before', 'after', 'between', 'exact'], true) ? $request->query('cond') : 'all';

        return [$c, $request->query('date') ?: null, $request->query('date2') ?: null];
    }

    private function applyDate($query, Request $request, string $column): array
    {
        [$c, $d1, $d2] = $this->cond($request);
        if ($c === 'all' || ! $d1) {
            return [];
        }
        $d1 = Carbon::parse($d1)->toDateString();
        switch ($c) {
            case 'before': $query->whereDate($column, '<', $d1);

                return ["Before $d1"];
            case 'after': $query->whereDate($column, '>', $d1);

                return ["After $d1"];
            case 'exact': $query->whereDate($column, $d1);

                return ["On $d1"];
            default:
                $d2 = $d2 ? Carbon::parse($d2)->toDateString() : $d1;
                $query->whereDate($column, '>=', $d1)->whereDate($column, '<=', $d2);

                return ["Between $d1 and $d2"];
        }
    }

    private function buildCirclehistory(Request $request): array
    {
        $div = $request->user()->id;
        $all = AllotmentFromCircle::query()->with('budgetCode:id,budget_code,scheme,object_class,model')->where('division_id', $div)->orderBy('source_time_stamp')->orderBy('id')->get();
        $prev = [];
        $rows = [];
        foreach ($all as $e) {
            $rows[$e->id] = ['sr' => $e->ledger_sr, 'date' => $e->allotment_date ? substr((string) $e->allotment_date, 0, 10) : null, 'ts' => (string) $e->source_time_stamp, 'code' => $e->budgetCode?->budget_code, 'scheme' => $e->budgetCode?->scheme, 'class' => $e->budgetCode?->object_class,
                'target' => (float) $e->target, 'amount' => (float) $e->amount, 'change' => (float) $e->amount - ($prev[$e->budget_code_id] ?? 0.0)];
            $prev[$e->budget_code_id] = (float) $e->amount;
        }
        $ids = AllotmentFromCircle::query()->where('division_id', $div);
        $filters = $this->applyDate($ids, $request, 'allotment_date');
        $keep = array_flip($ids->pluck('id')->all());
        $rows = array_values(array_filter($rows, fn ($k) => isset($keep[$k]), ARRAY_FILTER_USE_KEY));

        return [[['Sr.', 'sr', 'number'], ['Date', 'date', 'date'], ['Budget code', 'code'], ['Scheme', 'scheme'], ['Class', 'class'], ['Target', 'target', 'number'], ['Allotment (cumulative)', 'amount', 'money'], ['Change', 'change', 'money']], $rows, $filters, false];
    }

    private function buildRangehistory(Request $request): array
    {
        $q = AllotmentToRange::query()->with(['budgetCode:id,budget_code,scheme', 'range:id,name'])->where('division_id', $request->user()->id)->orderBy('ledger_sr');
        $filters = $this->applyDate($q, $request, 'source_time_stamp');
        $rows = $q->get()->map(fn ($e) => ['sr' => $e->ledger_sr, 'date' => $e->source_time_stamp ? Carbon::parse($e->source_time_stamp)->toDateString() : null, 'range' => $e->range?->name, 'code' => $e->budgetCode?->budget_code,
            'scheme' => $e->budgetCode?->scheme, 'target' => (float) $e->target, 'amount' => (float) $e->amount, 'remark' => $e->remark])->all();

        return [[['Sr.', 'sr', 'number'], ['Date', 'date', 'date'], ['Range', 'range'], ['Budget code', 'code'], ['Scheme', 'scheme'], ['Target (+/-)', 'target', 'number'], ['Allotment (+/-)', 'amount', 'money'], ['Remark', 'remark']], $rows, $filters, true];
    }
}
