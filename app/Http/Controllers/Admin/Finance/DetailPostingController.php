<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\BudgetCode;
use App\Models\OfficeOrderSetting;
use App\Models\OfficeProfile;
use App\Models\Voucher;
use App\Support\CurrentFinancialYear;
use App\Support\ListTools;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Detail posting of one advice: every voucher grouped by range and budget code with its deductions, subtotals per range and a grand total. */
class DetailPostingController extends Controller
{
    public function __invoke(Request $request, int $adviceNo): Response
    {
        $u = $request->user();
        abort_unless($u->isDivision(), 403);
        $vouchers = Voucher::query()->with('range:id,name')->forYear(CurrentFinancialYear::id())->where('advice_no', $adviceNo)->whereIn('range_id', $u->unitIds())->get();
        abort_if($vouchers->isEmpty(), 404);
        $first = $vouchers->first();
        $heads = BudgetCode::query()->whereIn('budget_code', $vouchers->pluck('budget_code')->unique())->pluck('operating_head', 'budget_code');

        $unit = fn ($v) => $v->range_id === $u->id ? ' Division' : (string) $v->range?->name;   // the Division office first
        // range, then budget code, then voucher serial
        $sorted = $vouchers->sort(fn ($a, $b) => strnatcasecmp($unit($a), $unit($b))
            ?: strnatcasecmp((string) $a->budget_code, (string) $b->budget_code)
            ?: ((int) $a->serial_number <=> (int) $b->serial_number))->values();
        $cols = ['payable' => 0.0, 'sgst' => 0.0, 'cgst' => 0.0, 'tds' => 0.0, 'cess' => 0.0, 'deposit' => 0.0, 'other' => 0.0, 'ded' => 0.0, 'net' => 0.0];
        $rows = [];
        $groups = [];
        $grand = $cols;
        $n = 0;
        foreach ($sorted->groupBy(fn ($v) => $v->range_id === $u->id ? 'Division' : $v->range?->name) as $range => $list) {
            $sub = $cols;
            $lines = [];
            foreach ($list as $v) {
                $line = ['sr' => ++$n, 'range' => $range, 'voucher_sr' => $v->entry_type.' '.$v->serial_number, 'code' => $v->budget_code.($v->model ? ' - '.$v->model : ''), 'place' => trim(($v->place ?: '').($v->round ? ' ('.$v->round.')' : '')),
                    'bill' => trim(($v->bill_no ?: '').($v->bill_date ? ' / '.\Illuminate\Support\Carbon::parse($v->bill_date)->format('d-m-Y') : '')), 'party' => $v->party_name,
                    'payable' => (float) $v->payable_total_amount, 'sgst' => (float) $v->deduction_sgst, 'cgst' => (float) $v->deduction_cgst, 'tds' => (float) $v->tds, 'cess' => (float) $v->deduction_labour_cess,
                    'deposit' => (float) $v->deposit_deduction_amount, 'other' => (float) $v->p_tax + (float) $v->gpf + (float) $v->cpf + (float) $v->group_insurance + (float) $v->other_deductions + (float) $v->deduction_igst,
                    'ded' => (float) $v->total_deduction, 'net' => (float) $v->net_amount];
                foreach ($cols as $k => $_) {
                    $sub[$k] += $line[$k];
                    $grand[$k] += $line[$k];
                }
                $lines[] = $line;
                $rows[] = $line;
            }
            $rows[] = ['_class' => 'subtotal-row', 'sr' => null, 'range' => "Total $range", 'voucher_sr' => null, 'code' => null, 'place' => null, 'bill' => null, 'party' => count($lines).' vouchers'] + $sub;
            $groups[] = ['range' => $range, 'lines' => $lines, 'sub' => $sub];
        }
        $rows[] = ['_class' => 'grand-total-row', 'sr' => null, 'range' => 'Grand total', 'voucher_sr' => null, 'code' => null, 'place' => null, 'bill' => null, 'party' => $sorted->count().' vouchers'] + $grand;

        $columns = [['Sr', 'sr', 'number'], ['Range', 'range'], ['Voucher Sr. No.', 'voucher_sr'], ['Budget Code & Model', 'code'], ['Place / Plot', 'place'], ['Bill No. & Date', 'bill'], ['Party Name', 'party'], ['Payable Total Amount', 'payable', 'money'],
            ['SGST Ded.', 'sgst', 'money'], ['CGST Ded.', 'cgst', 'money'], ['TDS', 'tds', 'money'], ['Labour Cess Ded.', 'cess', 'money'], ['Deposit Ded.', 'deposit', 'money'], ['P.Tax / GPF / CPF / Other Ded.', 'other', 'money'],
            ['Total Deduction', 'ded', 'money'], ['Net Payable Amount', 'net', 'money']];
        $header = ['Advice No' => $adviceNo, 'Advice Date' => $first->advice_date ? \Illuminate\Support\Carbon::parse($first->advice_date)->format('d-m-Y') : '', 'Bill Type' => $first->ifms_bill_type, 'Bill Register No' => $first->bill_register_no,
            'Bill Order Outward No' => $first->bill_order_outward_no, 'Operating Head' => $vouchers->map(fn ($v) => $heads[$v->budget_code] ?? null)->filter()->unique()->implode(', '), 'Scheme' => $vouchers->pluck('scheme')->filter()->unique()->implode(', '),
            'Object Class' => $vouchers->pluck('class')->filter()->unique()->implode(', '), 'EDP Code' => $vouchers->pluck('edp_code')->filter()->unique()->implode(', ')];

        if ($format = ListTools::exportFormat($request)) {
            return ListTools::export($format, 'Detail Posting - Advice '.$adviceNo, $columns, $rows, array_map(fn ($k, $v) => "$k: $v", array_keys($header), $header), 'DetailPosting_Advice'.$adviceNo.'_'.CurrentFinancialYear::model()->code);
        }

        // head-wise summary as the treasury posts it: one line per scheme and object class with the head code split into its parts
        $headRows = $vouchers->groupBy(fn ($v) => $v->scheme.'|'.$v->class)->map(function ($g) use ($heads) {
            $f = $g->first();
            $p = \App\Support\HeadCode::parts($f->scheme, $heads[$f->budget_code] ?? null, $f->class);

            return ['scheme' => $f->scheme, 'class' => $f->class, 'p' => $p, 'payable' => (float) $g->sum('payable_total_amount')];
        })->values()->all();

        $profile = OfficeProfile::where('user_id', $u->id)->first();

        return response()->view('admin.finance.advices.detail-posting', ['headRows' => $headRows, 'adviceNo' => $adviceNo, 'header' => $header, 'columns' => $columns, 'groups' => $groups, 'grand' => $grand, 'count' => $sorted->count(),
            'officeName' => $profile?->office_name_gujarati ?: ($profile?->office_name ?: 'સામાજિક વનીકરણ વિભાગ'), 'stamp' => OfficeOrderSetting::forUser($u->id)->dcf_stamp_text, 'fy' => CurrentFinancialYear::model()->code]);
    }
}
