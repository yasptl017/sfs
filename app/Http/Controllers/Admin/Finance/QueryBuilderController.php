<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentFinancialYear;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dynamic query builder over the vouchers (with their budget code and range): up to 3 filter rows, an order, and a choice of columns.
 * Only whitelisted columns and operators ever reach the SQL; values are bound. Ranges see only their own vouchers.
 */
class QueryBuilderController extends Controller
{
    /** key => [label, SQL expression, type text|number|money|date] */
    private const COLUMNS = [
        'range' => ['Range', 'v.range_name', 'text'], 'sr' => ['Sr No', 'v.serial_number', 'number'], 'entry_type' => ['Entry Type', 'v.entry_type', 'text'], 'month' => ['Month', 'v.entry_month', 'text'],
        'budget_code' => ['Budget Code', 'v.budget_code', 'text'], 'operating_head' => ['Operating Head', 'b.operating_head', 'text'], 'wing' => ['Wing', 'b.wing', 'text'], 'scheme' => ['Scheme', 'v.scheme', 'text'],
        'class' => ['Object Class', 'v.class', 'text'], 'model' => ['Model', 'v.model', 'text'], 'item' => ['Item', 'b.item', 'text'], 'payment_mode' => ['Payment Mode', 'v.payment_mode', 'text'],
        'round' => ['Round', 'v.round', 'text'], 'beat' => ['Beat', 'v.beat', 'text'], 'place' => ['Place', 'v.place', 'text'], 'bill_no' => ['Bill No', 'v.bill_no', 'text'], 'bill_date' => ['Bill Date', 'v.bill_date', 'date'],
        'description' => ['Description', 'v.description', 'text'], 'party_code' => ['Party Code', 'v.party_code', 'text'], 'party_name' => ['Party Name', 'v.party_name', 'text'], 'pan' => ['PAN', 'v.pan_card_no', 'text'],
        'gst_no' => ['GSTIN', 'v.gst_no', 'text'], 'bank' => ['Bank', 'v.bank_name', 'text'], 'account_no' => ['Account No', 'v.account_no', 'text'], 'ifsc' => ['IFSC', 'v.ifsc', 'text'],
        'sub_total' => ['Sub Total', 'v.sub_total', 'money'], 'payable' => ['Payable Total', 'v.payable_total_amount', 'money'], 'deduction' => ['Total Deduction', 'v.total_deduction', 'money'], 'net' => ['Net Amount', 'v.net_amount', 'money'],
        'received' => ['Received at Division', 'v.received_at_division', 'text'], 'rejected_reason' => ['Rejected Reason', 'v.rejected_reason', 'text'], 'advice_no' => ['Advice No', 'v.advice_no', 'number'], 'advice_date' => ['Advice Date', 'v.advice_date', 'date'],
        'treasury_status' => ['Treasury Status', 'v.treasury_status', 'text'], 'treasury_voucher_no' => ['Treasury Voucher No', 'v.treasury_voucher_no', 'text'], 'treasury_date' => ['Treasury Approval Date', 'v.treasury_approval_date', 'date'],
        'epayment' => ['ePayment Code', 'v.epayment_code', 'text'], 'final_no' => ['Final Voucher No', 'v.voucher_no_final', 'text'],
    ];

    private const DEFAULT = ['range', 'sr', 'entry_type', 'budget_code', 'scheme', 'model', 'place', 'bill_no', 'bill_date', 'party_name', 'payable', 'deduction', 'net', 'advice_no', 'treasury_status', 'treasury_voucher_no'];

    private const OPERATORS = ['=' => '=', '!=' => '<>', 'contains' => 'LIKE', '>' => '>', '<' => '<', '>=' => '>=', '<=' => '<=', 'between' => 'BETWEEN'];

    public function __invoke(Request $request): Response
    {
        $u = $request->user();
        abort_unless($u->isDivision() || $u->isRange(), 403);
        $fy = CurrentFinancialYear::id();

        $chosen = array_values(array_filter((array) $request->query('cols', []), fn ($k) => isset(self::COLUMNS[$k])));
        $cols = $chosen ?: self::DEFAULT;
        $order = isset(self::COLUMNS[$request->query('order')]) ? $request->query('order') : null;
        $dir = $request->query('dir') === 'desc' ? 'DESC' : 'ASC';

        $q = DB::table('vouchers as v')->leftJoin('budget_codes as b', fn ($j) => $j->on('b.budget_code', '=', 'v.budget_code')->on('b.financial_year_id', '=', 'v.financial_year_id'))->where('v.financial_year_id', $fy);
        $u->isRange() ? $q->where('v.range_id', $u->id) : $q->whereIn('v.range_id', $u->unitIds());

        // rejected vouchers are left out unless asked for, so the totals agree with the other reports
        $exclude = $request->query('excl', '1') !== '0';
        if ($exclude) {
            $q->whereNull('v.rejected_reason');
        }
        $lines = $exclude ? ['Rejected vouchers excluded'] : [];
        $errors = [];
        foreach ((array) $request->query('f', []) as $f) {
            $key = $f['col'] ?? '';
            $op = $f['op'] ?? '=';
            $val = trim((string) ($f['val'] ?? ''));
            $val2 = trim((string) ($f['val2'] ?? ''));
            if ($key === '' || ! isset(self::COLUMNS[$key]) || ! isset(self::OPERATORS[$op]) || ($val === '' && $op !== 'between')) {
                continue;
            }
            [$label, $expr, $type] = self::COLUMNS[$key];
            if (in_array($type, ['number', 'money'], true) && $op !== 'contains' && (! is_numeric($val) || ($op === 'between' && ! is_numeric($val2)))) {
                $errors[] = "$label needs a number.";

                continue;
            }
            if ($op === 'between') {
                $q->whereRaw("$expr BETWEEN ? AND ?", [$val, $val2 === '' ? $val : $val2]);
                $lines[] = "$label between $val and ".($val2 === '' ? $val : $val2);
            } elseif ($op === 'contains') {
                $q->whereRaw("$expr LIKE ?", ['%'.addcslashes($val, '%_\\').'%']);
                $lines[] = "$label contains \"$val\"";
            } else {
                $q->whereRaw("$expr ".self::OPERATORS[$op].' ?', [$val]);
                $lines[] = "$label $op $val";
            }
            if (count($lines) >= 4) {
                break;
            }
        }

        $select = [];
        foreach ($cols as $k) {
            $select[] = self::COLUMNS[$k][1]." AS `$k`";
        }
        $totals = [];
        $sumCols = array_values(array_filter($cols, fn ($k) => self::COLUMNS[$k][2] === 'money'));
        if ($sumCols) {
            $totals = (array) (clone $q)->selectRaw(implode(', ', array_map(fn ($k) => 'COALESCE(SUM('.self::COLUMNS[$k][1]."), 0) AS `$k`", $sumCols)))->first();
        }
        $q->selectRaw(implode(', ', $select));
        $q->orderByRaw(($order ? self::COLUMNS[$order][1] : 'v.range_name')." $dir")->orderBy('v.entry_type')->orderBy('v.serial_number');

        $columns = array_map(fn ($k) => [self::COLUMNS[$k][0], $k, self::COLUMNS[$k][2]], $cols);
        if ($format = ListTools::exportFormat($request)) {
            $rows = $q->limit(100000)->get()->map(fn ($r) => (array) $r)->all();
            if ($totals) {
                $t = array_fill_keys($cols, null);
                foreach ($sumCols as $k) {
                    $t[$k] = $totals[$k];
                }
                if (! in_array($cols[0], $sumCols, true)) {
                    $t[$cols[0]] = 'Total';
                }
                $rows[] = $t;
            }

            return ListTools::export($format, 'Query Builder', $columns, $rows, $lines, 'QueryBuilder_'.CurrentFinancialYear::model()->code);
        }

        $page = $q->paginate(100)->withQueryString();

        return response()->view('admin.reports.query-builder', ['columns' => $columns, 'page' => $page, 'totals' => $totals, 'all' => self::COLUMNS, 'cols' => $cols, 'filters' => array_pad(array_values((array) $request->query('f', [])), 3, []),
            'operators' => array_keys(self::OPERATORS), 'order' => $order, 'dir' => strtolower($dir), 'errors' => $errors, 'exclude' => $exclude]);
    }
}
