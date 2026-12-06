<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Advice + Range: payable of every advice split by range (cross-tab), and the register of advices with their treasury result. */
class AdviceRangeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $u = $request->user();
        abort_unless($u->isDivision(), 403);
        $fy = CurrentFinancialYear::id();
        $tab = $request->query('tab') === 'list' ? 'list' : 'matrix';
        $status = in_array($request->query('status'), ['Approved', 'Pending', 'Query'], true) ? $request->query('status') : 'ALL';
        $month = in_array($request->query('month'), ExpenditureReport::MONTHS, true) ? $request->query('month') : null;
        $advices = array_values(array_filter(array_map('intval', (array) $request->query('advice_no', []))));
        $rangeIds = array_values(array_filter(array_map('intval', (array) $request->query('range', []))));
        $allRanges = $u->units()->values();   // Division first, then the ranges by name

        $base = DB::table('vouchers as v')->where('v.financial_year_id', $fy)->whereNotNull('v.advice_no')->whereIn('v.range_id', $allRanges->pluck('id'));
        if ($status === 'Approved') {
            $base->where('v.treasury_status', 'Approved');
        } elseif ($status === 'Pending') {
            $base->where(fn ($w) => $w->whereNull('v.treasury_status')->orWhere('v.treasury_status', 'Pending'));
        } elseif ($status === 'Query') {
            $base->where('v.treasury_status', 'Query');
        }
        if ($month) {
            $base->whereRaw(ExpenditureReport::approvedSql('v', $fy, $month, 'in'));
        }
        if ($advices) {
            $base->whereIn('v.advice_no', $advices);
        }
        if ($rangeIds) {
            $base->whereIn('v.range_id', $rangeIds);
        }

        $adviceOptions = DB::table('vouchers')->where('financial_year_id', $fy)->whereNotNull('advice_no')->distinct()->orderBy('advice_no')->pluck('advice_no');
        $statusLabel = ['ALL' => 'All', 'Approved' => 'Approved', 'Pending' => 'Pending at Treasury', 'Query' => 'Query by Treasury'];
        $filters = [
            ['name' => 'status', 'label' => 'Treasury status', 'type' => 'select', 'options' => $statusLabel, 'default' => $status],
            ['name' => 'month', 'label' => 'Treasury approval month', 'type' => 'select', 'options' => ['' => 'Any'] + array_combine(ExpenditureReport::MONTHS, ExpenditureReport::MONTHS), 'default' => $month],
            ['name' => 'advice_no', 'label' => 'Advice no.', 'type' => 'multi', 'options' => $adviceOptions->combine($adviceOptions)->all()],
            ['name' => 'range', 'label' => 'Range', 'type' => 'multi', 'options' => $allRanges->pluck('name', 'id')->all()],
        ];
        $filterLines = ['Treasury status: '.$statusLabel[$status], 'Approval month: '.($month ?: 'any')];

        if ($tab === 'matrix') {
            $cells = (clone $base)->groupBy('v.range_id', 'v.advice_no')->selectRaw('v.range_id, v.advice_no, SUM(v.payable_total_amount) amt')->get();
            $dates = (clone $base)->groupBy('v.advice_no')->selectRaw('v.advice_no, MAX(v.advice_date) d')->pluck('d', 'advice_no');
            $nos = $cells->pluck('advice_no')->unique()->sort()->values();
            $columns = [['Range', 'range']];
            foreach ($nos as $no) {
                $columns[] = [$no.' ('.($dates[$no] ? Carbon::parse($dates[$no])->format('d-m-Y') : '-').')', 'a'.$no, 'money'];
            }
            $columns[] = ['Cumulative Total', 'cum', 'money'];
            $by = [];
            foreach ($cells as $c) {
                $by[$c->range_id]['a'.$c->advice_no] = (float) $c->amt;
            }
            $rows = [];
            $totals = ['range' => 'Total', 'cum' => 0.0, '_class' => 'grand-total-row'];
            foreach ($allRanges as $r) {
                if ($rangeIds && ! in_array($r->id, $rangeIds, true)) {
                    continue;
                }
                $line = ['range' => $r->name, 'cum' => 0.0];
                foreach ($nos as $no) {
                    $v = (float) ($by[$r->id]['a'.$no] ?? 0);
                    $line['a'.$no] = $v;
                    $line['cum'] += $v;
                    $totals['a'.$no] = ($totals['a'.$no] ?? 0) + $v;
                }
                $totals['cum'] += $line['cum'];
                $rows[] = $line;
            }
            $rows[] = $totals;
            $def = 'Rows = ranges, columns = advices in order (number and date), each cell = payable of that range in that advice; the last column is the range\'s cumulative total across the advices shown.';
        } else {
            $q = (clone $base)->groupBy('v.advice_no')->orderBy('v.advice_no')->selectRaw(
                'v.advice_no, MAX(v.advice_date) advice_date, MAX(v.ifms_bill_type) bill_type, MAX(v.bill_register_no) register, MAX(v.bill_order_outward_no) outward, MAX(v.scheme) scheme, MAX(v.class) class, COUNT(*) vouchers, '
                .'SUM(v.payable_total_amount) payable, SUM(v.total_deduction) ded, SUM(v.net_amount) net, MAX(v.gst_challan_no) gst, MAX(v.treasury_status) status, MAX(v.treasury_voucher_no) tvn, MAX(v.treasury_approval_date) tdate, '
                .'MAX(v.epayment_code) epay, MAX(v.treasury_return_date) rdate, MAX(v.treasury_return_reason) rreason');
            $rows = $q->get()->map(fn ($r) => (array) $r)->all();
            foreach ($rows as &$r) {
                $r['status'] = $r['status'] ?: 'Pending';
            }
            unset($r);
            $columns = [['Advice No', 'advice_no', 'number'], ['Advice Date', 'advice_date', 'date'], ['Bill Type', 'bill_type'], ['Bill Register No', 'register'], ['Outward No', 'outward'], ['Scheme', 'scheme'], ['Object Class', 'class'], ['Voucher Count', 'vouchers', 'number'],
                ['Payable Total', 'payable', 'money'], ['Total Deduction', 'ded', 'money'], ['Net Amount', 'net', 'money'], ['GST Challan No', 'gst'], ['Treasury Status', 'status'], ['Treasury Voucher No', 'tvn'], ['Treasury Approval Date', 'tdate', 'date'],
                ['ePayment Code', 'epay'], ['Return Date', 'rdate', 'date'], ['Return Reason', 'rreason']];
            $t = ['_class' => 'grand-total-row', 'advice_no' => null, 'advice_date' => null, 'bill_type' => 'Total'];
            foreach (['vouchers', 'payable', 'ded', 'net'] as $k) {
                $t[$k] = array_sum(array_map(fn ($r) => (float) $r[$k], $rows));
            }
            $rows[] = $t;
            $def = 'One row per advice with its treasury result. Scheme and object class are shown for the advice (an advice is made for one scheme and class).';
        }

        if ($format = ListTools::exportFormat($request)) {
            return ListTools::export($format, 'Advice + Range', array_map(fn ($c) => [$c[0], $c[1], $c[2] ?? 'text'], $columns), $rows, $filterLines, 'AdviceRange_'.($tab === 'list' ? 'Register' : 'Matrix').'_'.CurrentFinancialYear::model()->code);
        }

        return response()->view('admin.reports.grid', ['spec' => ['title' => 'Advice + Range', 'definition' => $def, 'filters' => $filters, 'kpis' => [], 'columns' => $columns, 'rows' => $rows,
            'tabs' => ['matrix' => 'Cross-tab (range x advice)', 'list' => 'Advice register'], 'tab' => $tab]]);
    }
}
