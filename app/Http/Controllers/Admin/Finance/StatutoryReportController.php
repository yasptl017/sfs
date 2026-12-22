<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\DivisionSetting;
use App\Models\OfficeProfile;
use App\Models\Voucher;
use App\Support\AmountInWords;
use App\Support\CurrentFinancialYear;
use App\Support\ExpenditureReport;
use App\Support\Format;
use App\Support\ListTools;
use App\Support\MonthlyReportData;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Division's statutory and treasury statements, one print page each (also Excel / CSV / PDF):
 *   - per advice (bill): billwise party payment, GST report / billwise, TDS report, income-tax schedule, GPF / NPS / P.Tax reports
 *   - per month or year: GST billwise, GST report, TDS, labour cess, P.Tax
 *   - reconciliation with the circle: expenditure by month, receipts, certificate, forwarding letter
 *   - bill tracking (bills posted in a month)
 * Every statement is built from the live vouchers; the figures tie to the advice / treasury documents.
 */
class StatutoryReportController extends Controller
{
    public const ADVICE_KINDS = [
        'billwise-party' => ['Billwise Party Payment Report', 'Every voucher of the advice with its taxes, deductions and net, subtotalled per party'],
        'gst' => ['GST Report', 'GST recovered from each party of the advice (range, party, GST no., SGST / CGST / IGST)'],
        'gst-billwise' => ['GST Billwise', 'GST deduction invoice by invoice, subtotalled per GST number'],
        'tds' => ['TDS Report', '9510 Income Tax recovered from each party of the advice'],
        'tds-new' => ['Income Tax Schedule (TDS bill)', 'Schedule of income tax deduction with the DDO particulars and verification'],
        'gpf' => ['GPF Report', 'GPF recovered from the daily wagers of a salary advice'],
        'nps' => ['NPS Report', 'NPS (CPF) recovered from the daily wagers of a salary advice'],
        'ptax' => ['P.Tax Report', '9570 Professional tax recovered from the daily wagers of a salary advice'],
    ];

    public const PERIOD_KINDS = [
        'gst-billwise' => ['GST Billwise', 'GST deduction invoice by invoice with ePayment code and treasury voucher'],
        'gst' => ['GST Report', 'GST recovered, party by party, range by range'],
        'tds' => ['TDS Report', '9510 Income Tax recovered, party by party'],
        'labour-cess' => ['Labour Cess Report', '0230 Labour cess recovered, party by party'],
        'ptax' => ['P.Tax Report', '9570 Professional tax of the daily wagers'],
        'dbt' => ['DBT Report', 'Beneficiary-wise DBT schemes detail (with district and taluka codes)'],
    ];

    private const BILL_TYPES = ['Contingency', 'Simple Receipt'];

    // ============================================================================================== per advice
    public function advice(Request $request, int $adviceNo, string $kind): Response
    {
        $u = $request->user();
        abort_unless($u?->isDivision() && isset(self::ADVICE_KINDS[$kind]), $u?->isDivision() ? 404 : 403);
        $vouchers = Voucher::query()->visibleTo($u)->forYear(CurrentFinancialYear::id())->where('advice_no', $adviceNo)->with('range:id,name')
            ->orderBy('range_id')->orderBy('entry_type')->orderBy('serial_number')->get();
        abort_if($vouchers->isEmpty(), 404);
        $first = $vouchers->first();
        $billNo = $this->billNo($first);
        $date = $first->advice_date ? Carbon::parse($first->advice_date) : null;
        $monthLabel = $date ? strtoupper($date->format('F-Y')) : '';
        $isIfms = $first->payment_mode !== 'SNA';
        $unit = fn ($v) => $v->range_id === $u->id ? 'Division' : (string) $v->range?->name;
        $gst = fn ($v) => (float) $v->deduction_sgst + (float) $v->deduction_cgst + (float) $v->deduction_igst;
        $tail = fn (float $amount) => 'Bill No. '.$billNo.' on Dt. '.($date?->format('d/m/Y') ?? '').' of Rs.'.Format::inr($amount, 0).'/-  In Words: '.$this->words($amount);

        $spec = ['kind' => $kind, 'filename' => str_replace([' ', '(', ')'], '', self::ADVICE_KINDS[$kind][0]).'_Bill'.$billNo.'_Advice'.$adviceNo, 'back' => [route('division.advices.show', $adviceNo), 'Advice '.$adviceNo]];
        $resolution = [config($isIfms ? 'statutory.resolution_ifms' : 'statutory.resolution_cheque')];

        switch ($kind) {
            case 'billwise-party':
                $withIgst = $vouchers->contains(fn ($v) => (float) $v->igst > 0 || (float) $v->deduction_igst > 0);
                $cols = [['No.', 'sr', 'number'], ['Party Name', 'party'], ['Account No.', 'account'], ['Work Description', 'desc'], ['Bill No.', 'bill_no'], ['Bill Date', 'bill_date', 'date'], ['Amount', 'amount', 'money'],
                    ['Add. SGST', 'sgst', 'money'], ['Add. CGST', 'cgst', 'money']];
                if ($withIgst) {
                    $cols[] = ['Add. IGST', 'igst', 'money'];
                }
                array_push($cols, ['Adjustment', 'adj', 'money'], ['Payable Total Amount', 'payable', 'money'], ['Deduction SGST', 'dsgst', 'money'], ['Deduction CGST', 'dcgst', 'money']);
                if ($withIgst) {
                    $cols[] = ['Deduction IGST', 'digst', 'money'];
                }
                array_push($cols, ['TDS', 'tds', 'money'], ['Other Deductions', 'other', 'money'], ['Total Deduction', 'ded', 'money'], ['Net Amount', 'net', 'money']);
                $sumKeys = ['amount', 'sgst', 'cgst', 'igst', 'adj', 'payable', 'dsgst', 'dcgst', 'digst', 'tds', 'other', 'ded', 'net'];
                $rows = [];
                $grand = array_fill_keys($sumKeys, 0.0);
                $n = 0;
                foreach ($vouchers->sortBy(fn ($v) => mb_strtolower($v->party_name ?: $v->bene_full_name).'|'.$v->account_no)->groupBy(fn ($v) => mb_strtolower($v->party_name ?: $v->bene_full_name).'|'.$v->account_no) as $list) {
                    $sub = array_fill_keys($sumKeys, 0.0);
                    foreach ($list as $v) {
                        $line = ['sr' => ++$n, 'party' => $v->party_name ?: $v->bene_full_name, 'account' => (string) $v->account_no, 'desc' => $v->description, 'bill_no' => $v->bill_no, 'bill_date' => $v->bill_date, 'amount' => (float) ($v->amount_as_per_approved_rate ?? $v->sub_total),
                            'sgst' => (float) $v->sgst, 'cgst' => (float) $v->cgst, 'igst' => (float) $v->igst, 'adj' => (float) $v->adjustment, 'payable' => (float) $v->payable_total_amount, 'dsgst' => (float) $v->deduction_sgst, 'dcgst' => (float) $v->deduction_cgst,
                            'digst' => (float) $v->deduction_igst, 'tds' => (float) $v->tds, 'ded' => (float) $v->total_deduction, 'net' => (float) $v->net_amount];
                        $line['other'] = round($line['ded'] - $line['dsgst'] - $line['dcgst'] - $line['digst'] - $line['tds'], 2);
                        foreach ($sumKeys as $k) {
                            $sub[$k] += $line[$k];
                            $grand[$k] += $line[$k];
                        }
                        $rows[] = $line;
                    }
                    $f = $list->first();
                    $rows[] = ['_class' => 'subtotal-row', '_label' => 'Total of '.($f->party_name ?: $f->bene_full_name).' | '.$f->account_no, '_span' => 6] + $sub;
                }
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Grand Total', '_span' => 6] + $grand;
                $spec += ['title' => 'STATEMENT SHOWING THE BILLWISE AND PARTYWISE PAYMENT AND DEDUCTION DETAILS', 'subtitle' => 'FOR PAYMENT of '.$monthLabel.' (Bill No. '.$billNo.')', 'landscape' => true, 'head' => $resolution, 'columns' => $cols, 'rows' => $rows, 'sign' => 'dcf', 'nowrap' => ['account', 'bill_no', 'sr'], 'widths' => ['party' => '13%', 'desc' => '20%', 'account' => '9%', 'bill_no' => '6%']];
                break;

            case 'gst':
                $rows = [];
                $tot = ['amount' => 0.0, 'sgst' => 0.0, 'cgst' => 0.0, 'igst' => 0.0, 'total' => 0.0];
                $n = 0;
                $groups = $vouchers->filter(fn ($v) => $gst($v) > 0)->sortBy(fn ($v) => ($unit($v) === 'Division' ? '0' : '1').$unit($v).'|'.mb_strtolower($v->party_name))->groupBy(fn ($v) => $unit($v).'|'.$v->party_name.'|'.$v->gst_no);
                foreach ($groups as $list) {
                    $f = $list->first();
                    $line = ['sr' => ++$n, 'range' => $unit($f), 'party' => $f->party_name, 'gst_no' => $f->gst_no, 'amount' => (float) $list->sum(fn ($v) => $v->amount_as_per_approved_rate ?? $v->sub_total), 'sgst' => (float) $list->sum('deduction_sgst'),
                        'cgst' => (float) $list->sum('deduction_cgst'), 'igst' => (float) $list->sum('deduction_igst')];
                    $line['total'] = $line['sgst'] + $line['cgst'] + $line['igst'];
                    foreach ($tot as $k => $_) {
                        $tot[$k] += $line[$k];
                    }
                    $rows[] = $line;
                }
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4] + $tot;
                $spec += ['title' => 'STATEMENT SHOWING THE DETAILS OF NAME AND ACCOUNT NO. OF LABOURERS / PARTY FOR PAYMENT of '.$monthLabel.' (Bill No. '.$billNo.')', 'landscape' => true, 'head' => $resolution, 'columns' => $this->gstCols(), 'rows' => $rows, 'sign' => 'contact', 'nowrap' => ['range', 'gst_no', 'igst'], 'widths' => ['igst' => '12mm'], 'after' => [$tail($tot['total'])]];
                break;

            case 'gst-billwise':
                [$rows, $tot] = $this->gstInvoiceRows($vouchers->filter(fn ($v) => $gst($v) > 0), false);
                $spec += ['title' => 'GST Deduction Report for '.ucfirst(strtolower($date?->format('F-Y') ?? '')).' (Bill No. '.$billNo.')', 'landscape' => true, 'columns' => $this->gstInvoiceCols(false), 'rows' => $rows, 'sign' => 'contact', 'nowrap' => ['gst_no', 'invoice', 'invoice_date', 'igst'], 'widths' => ['igst' => '12mm'], 'after' => [$tail($tot['total'])]];
                break;

            case 'tds':
                $items = MonthlyReportData::partyDeductions($vouchers, 'tds', 'taxable', 'amount', 'FORESTRY WORKS');
                $rows = array_map(fn ($i) => $i + ['note' => ''], $items);
                $total = (float) array_sum(array_column($items, 'amount'));
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4, 'taxable' => (float) array_sum(array_column($items, 'taxable')), 'amount' => $total];
                $spec += ['title' => self::head('tds')[0], 'subtitle' => 'Statement Showing the Recovered Income Tax (T.D.S.) for the Bill No. '.$billNo.':', 'columns' => $this->tdsCols('The recovered income tax (T.D.S.)'), 'rows' => $rows,
                    'after' => ['Rs.'.Format::inr($total, 0).'/-  In Words: '.$this->words($total).'    Dt. '.($date?->format('d/m/Y') ?? '')], 'sign' => 'dcf'];
                break;

            case 'tds-new':
                $items = MonthlyReportData::partyDeductions($vouchers, 'tds', 'taxable', 'amount', 'FORESTRY WORKS');
                $rows = [];
                foreach ($items as $i) {
                    $rows[] = ['sr' => $i['sr_no'], 'party' => $i['party_name'], 'pan' => $i['pan'], 'profession' => '-', 'taxable' => $i['taxable'], 'tax' => $i['amount'], 'surcharge' => 0.0, 'cess' => 0.0, 'total' => $i['amount'], 'remarks' => ''];
                }
                $total = (float) array_sum(array_column($items, 'amount'));
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4, 'taxable' => (float) array_sum(array_column($items, 'taxable')), 'tax' => $total, 'surcharge' => 0.0, 'cess' => 0.0, 'total' => $total];
                $o = $this->office($request);
                $spec += ['title' => 'Schedule of Income Tax Deduction for the Month of '.ucfirst(strtolower($date?->format('F-Y') ?? '')), 'numbering' => true, 'landscape' => true, 'sign' => 'verify', 'verify_name' => $o['officer'],
                    'meta' => ['Name of DDO' => $o['officer'], 'Cardex No.' => $o['cardex'], 'Bill No.' => $billNo, 'DDO Code No.' => $o['ddo'], 'Major Head' => '', 'e-mail ID' => $o['email'], 'Name of Department' => 'Forest & Environment Department',
                        'Phone No. with STD Code' => $o['phone'], 'Mobile No' => $o['mobile'], 'Name of Ministry' => 'Forest & Environment', 'Name of Office' => $o['office_long'], 'Address with Pin Code' => $o['address'], 'Taluka' => $o['taluka'],
                        'Pin Code No' => $o['pin'], 'District' => $o['district'], 'D.D.O. Registration No (if any)' => '--', 'Tax Account Number (TAN)' => $o['tan']],
                    'columns' => [['Sr. No.', 'sr', 'number'], ['Name of the Party', 'party'], ['PAN No. of Party', 'pan'], ['Profession / Bill No. & Date', 'profession'], ['Taxable Amount', 'taxable', 'money'], ['Tax Deducted Rs.', 'tax', 'money', 'INCOME TAX DEDUCTION (For Non-Salary)'],
                        ['Surcharge Rs.', 'surcharge', 'money', 'INCOME TAX DEDUCTION (For Non-Salary)'], ['Edu-cess Rs.', 'cess', 'money', 'INCOME TAX DEDUCTION (For Non-Salary)'], ['Total Tax Deducted Rs. (Sum of Col. 6+7+8)', 'total', 'money', 'INCOME TAX DEDUCTION (For Non-Salary)'], ['REMARKS', 'remarks']],
                    'rows' => $rows, 'after' => ['Rs. '.Format::inr($total, 0).'/- '.$this->words($total), 'Date- '.($date?->format('d/m/Y') ?? '')],
                    'note' => ($o['officer'] && $o['ddo'] && $o['tan']) ? null : 'The DDO name, DDO code and TAN are blank: fill them in the Office profile (and the cardex no., phone and e-mail in Division settings).'];
                break;

            default: // gpf, nps, ptax: the salary vouchers of the advice
                $lines = $this->salaryLines($vouchers->where('entry_type', 'D.Wagers Salary'), $unit);
                $key = ['gpf' => 'gpf', 'nps' => 'cpf', 'ptax' => 'p_tax'][$kind];
                $lines = array_values(array_filter($lines, fn ($l) => $l[$key] > 0));
                $rows = [];
                foreach ($lines as $i => $l) {
                    $rows[] = $kind === 'ptax'
                        ? ['sr' => $i + 1, 'range' => $l['range'], 'name' => $l['name'], 'month' => $l['month'], 'gross' => $l['gross'], 'deducted' => $l['p_tax'], 'recovered' => $l['p_tax'], 'voucher' => $l['voucher'], 'remarks' => '']
                        : ['sr' => $i + 1, 'range' => $l['range'], 'name' => $l['name'], 'month' => $l['month'], 'no' => $kind === 'gpf' ? $l['gpf_no'] : $l['cpf_no'], 'basic' => $l['basic'], 'grade' => $l['grade'], 'amount' => $l[$key]];
                }
                if ($kind === 'ptax') {
                    $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4, 'gross' => (float) array_sum(array_column($rows, 'gross')), 'deducted' => (float) array_sum(array_column($rows, 'deducted')), 'recovered' => (float) array_sum(array_column($rows, 'recovered'))];
                    $cols = [['Sr. No.', 'sr', 'number'], ['Range', 'range'], ['Daily Wagers Name', 'name'], ['Salary Month', 'month'], ['Gross Total of Salary', 'gross', 'money'], ['Deducted Pro. Tax', 'deducted', 'money'], ['Recovered Professional Tax', 'recovered', 'money'], ['Voucher No.', 'voucher'], ['Remarks', 'remarks']];
                    $spec += ['title' => self::head('ptax')[0], 'subtitle' => 'Statement Showing the details of Prof. Tax for the Bill No. '.$billNo.'   '.self::head('ptax')[1]];
                } else {
                    $label = strtoupper($kind);
                    $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 5, 'basic' => (float) array_sum(array_column($rows, 'basic')), 'grade' => (float) array_sum(array_column($rows, 'grade')), 'amount' => (float) array_sum(array_column($rows, 'amount'))];
                    $cols = [['Sr. No.', 'sr', 'number'], ['Range', 'range'], ['Name', 'name'], ['Salary Month', 'month'], [$label.' No.', 'no'], ['Basic Pay', 'basic', 'money'], ['Grade Pay', 'grade', 'money'], [$label.' Deducted', 'amount', 'money']];
                    $spec += ['title' => $label.' Report for '.($first->payment_mode ?: 'IFMS'), 'subtitle' => 'Bill No. '.$billNo, 'landscape' => true];
                }
                $spec += ['columns' => $cols, 'rows' => $rows, 'sign' => 'dcf', 'note' => $lines ? null : 'This advice has no daily-wager salary vouchers with this deduction.'];
        }

        return $this->respond($request, $spec);
    }

    // ============================================================================================== month / year
    public function period(Request $request, string $kind): Response
    {
        $u = $request->user();
        abort_unless($u?->isDivision() && isset(self::PERIOD_KINDS[$kind]), $u?->isDivision() ? 404 : 403);
        [$v, $p] = $this->periodVouchers($request);
        $unit = fn ($r) => $r->range_id === $u->id ? 'Division' : (string) $r->range_name;
        $spec = ['kind' => $kind, 'filename' => str_replace(' ', '', self::PERIOD_KINDS[$kind][0]).'_'.$p['file'], 'back' => [route('reports.centre'), 'All reports'], 'filters' => $p['lines'], 'blue' => true];
        $isIfms = ($request->query('payment_mode', 'IFMS')) !== 'SNA';

        switch ($kind) {
            case 'gst-billwise':
                $withVoucher = true;
                [$rows, $tot] = $this->gstInvoiceRows($v->filter(fn ($r) => (float) $r->deduction_sgst + (float) $r->deduction_cgst + (float) $r->deduction_igst > 0), true, $p['year']);
                $spec += ['title' => 'GST Deduction Report for '.($p['year'] ? 'Year : '.$p['yearCode'] : 'the month of '.$p['label']), 'columns' => $this->gstInvoiceCols($withVoucher), 'rows' => $rows, 'landscape' => true, 'sign' => 'none', 'nowrap' => ['epay', 'tvoucher', 'tdate', 'gst_no', 'invoice', 'invoice_date', 'igst'], 'widths' => ['igst' => '12mm']];
                break;

            case 'gst':
                $rows = [];
                $tot = ['amount' => 0.0, 'sgst' => 0.0, 'cgst' => 0.0, 'igst' => 0.0, 'total' => 0.0];
                $n = 0;
                $groups = $v->filter(fn ($r) => (float) $r->deduction_sgst + (float) $r->deduction_cgst + (float) $r->deduction_igst > 0)
                    ->sortBy(fn ($r) => ($unit($r) === 'Division' ? '0' : '1').$unit($r).'|'.mb_strtolower($r->party_name))->groupBy(fn ($r) => $unit($r).'|'.$r->party_name.'|'.$r->gst_no);
                foreach ($groups as $list) {
                    $f = $list->first();
                    $line = ['sr' => ++$n, 'range' => $unit($f), 'party' => $f->party_name, 'gst_no' => $f->gst_no, 'amount' => (float) $list->sum(fn ($r) => $r->amount_as_per_approved_rate ?? $r->sub_total), 'sgst' => (float) $list->sum('deduction_sgst'),
                        'cgst' => (float) $list->sum('deduction_cgst'), 'igst' => (float) $list->sum('deduction_igst')];
                    $line['total'] = $line['sgst'] + $line['cgst'] + $line['igst'];
                    foreach ($tot as $k => $_) {
                        $tot[$k] += $line[$k];
                    }
                    $rows[] = $line;
                }
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4] + $tot;
                $spec += ['head' => [config($isIfms ? 'statutory.resolution_ifms' : 'statutory.resolution_cheque')], 'title' => 'STATEMENT SHOWING THE DETAILS OF NAME AND ACCOUNT NO. OF LABOURERS / PARTY FOR PAYMENT '.($p['year'] ? 'for Year : '.$p['yearCode'] : 'for the month of '.$p['label']),
                    'landscape' => true, 'columns' => $this->gstCols(), 'rows' => $rows, 'sign' => 'contact', 'nowrap' => ['range', 'gst_no', 'igst'], 'widths' => ['igst' => '12mm'], 'after' => ['Total GST recovered: Rs.'.Format::inr($tot['total'], 0).'/-  In Words: '.$this->words($tot['total'])]];
                break;

            case 'tds':
            case 'labour-cess':
                $isTds = $kind === 'tds';
                $items = MonthlyReportData::partyDeductions($v, $isTds ? 'tds' : 'deduction_labour_cess', 'taxable', 'amount', 'FORESTRY WORKS');
                $rows = array_map(fn ($i) => $i + ['note' => ''], $items);
                $total = (float) array_sum(array_column($items, 'amount'));
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4, 'taxable' => (float) array_sum(array_column($items, 'taxable')), 'amount' => $total];
                $h = self::head($kind);
                $spec += ['title' => $h[0], 'subtitle' => ($isTds ? 'Statement Showing the Recovered Income Tax (T.D.S.) for ' : 'Statement Showing the Recovered Labour Cess for ').($p['year'] ? 'Year : '.$p['yearCode'] : 'the month of '.$p['label']).'   '.$h[1],
                    'columns' => $this->tdsCols($isTds ? 'The recovered income tax (T.D.S.)' : 'The recovered Labour Cess'), 'rows' => $rows, 'after' => ['Rs.'.Format::inr($total, 0).'/-  In Words: '.$this->words($total)]];
                break;

            case 'dbt':
                $distRows = DB::table('districts')->get(['id', 'name', 'district_code']);
                $distCode = [];
                $distNameById = [];
                foreach ($distRows as $d) {
                    $distCode[mb_strtolower(trim($d->name))] = $d->district_code;
                    $distNameById[$d->id] = mb_strtolower(trim($d->name));
                }
                $talCode = [];
                foreach (DB::table('talukas')->get(['district_id', 'name', 'taluka_code']) as $t) {
                    $dKey = $distNameById[$t->district_id] ?? '';
                    $talCode[$dKey.'|'.mb_strtolower(trim($t->name))] = $t->taluka_code;
                }
                $beneRows = $v->filter(fn ($r) => in_array($r->entry_type, ['Bene. Entry', 'WL Bene. Entry'], true))->values();
                $rows = [];
                $total = 0.0;
                foreach ($beneRows as $i => $r) {
                    $dKey = mb_strtolower(trim((string) $r->district));
                    $tKey = $dKey.'|'.mb_strtolower(trim((string) $r->taluka));
                    $amt = (float) $r->net_amount;
                    $total += $amt;
                    $mLabel = $r->treasury_approval_date ? Carbon::parse($r->treasury_approval_date)->format('M-Y') : ($r->treasury_approval_month ? $r->treasury_approval_month.'-'.Carbon::parse(ExpenditureReport::window(CurrentFinancialYear::id(), $r->treasury_approval_month)['start'])->format('Y') : '');
                    $rows[] = [
                        'sr' => $i + 1,
                        'scheme' => $r->scheme,
                        'model' => $r->sf_model_year ?: $r->model,
                        'month_year' => $mLabel,
                        'bene_name' => $r->bene_full_name ?: $r->party_name,
                        'mobile' => $r->mobile_no,
                        'address' => $r->address ?: $r->village,
                        'district' => $r->district,
                        'district_code' => $distCode[$dKey] ?? '',
                        'taluka' => $r->taluka,
                        'taluka_code' => $talCode[$tKey] ?? '',
                        'amount' => $amt,
                        'transfer_date' => $r->treasury_approval_date,
                        'app_date' => $r->bene_application_date,
                        'sanction_date' => $r->bene_application_sanctioned_date,
                    ];
                }
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 11, 'amount' => $total];
                $spec += [
                    'title' => 'Beneficiary wise DBT Schemes Detail for '.($p['year'] ? 'Year : '.$p['yearCode'] : 'the month of '.$p['label']),
                    'landscape' => true,
                    'blue' => true,
                    'compact' => true,
                    'sign' => 'dcf',
                    'nowrap' => ['sr', 'month_year', 'mobile', 'district_code', 'taluka_code', 'transfer_date', 'app_date', 'sanction_date'],
                    'widths' => ['scheme' => '26mm', 'model' => '22mm', 'district' => '18mm', 'taluka' => '18mm'],
                    'rows' => $rows,
                    'columns' => [
                        ['Sr. No.', 'sr', 'number'],
                        ['DBT Scheme Name', 'scheme'],
                        ['Model', 'model'],
                        ['Month & Year', 'month_year'],
                        ['Beneficiary Name', 'bene_name'],
                        ['Contact / Mobile No.', 'mobile'],
                        ['Address', 'address'],
                        ['District', 'district'],
                        ['District Code', 'district_code', 'number'],
                        ['Taluka', 'taluka'],
                        ['Taluka Code', 'taluka_code', 'number'],
                        ['Fund Transferred (in. Rs.)', 'amount', 'rupee'],
                        ['Benefit given date (fund Transfer)', 'transfer_date', 'date'],
                        ['Application Date', 'app_date', 'date'],
                        ['Application Sanctioned Date', 'sanction_date', 'date'],
                    ],
                    'after' => ['Rs. '.Format::inr($total, 0).'/-  In Words: '.$this->words($total)],
                    'note' => 'Includes treasury-approved SF and WL beneficiary vouchers. District and Taluka codes come from Office Setup -> Districts & talukas.',
                ];
                break;

            default: // ptax
                $lines = $this->salaryLines($v->where('entry_type', 'D.Wagers Salary'), $unit);
                $lines = array_values(array_filter($lines, fn ($l) => $l['p_tax'] > 0));
                $rows = [];
                foreach ($lines as $i => $l) {
                    $rows[] = ['sr' => $i + 1, 'range' => $l['range'], 'name' => $l['name'], 'month' => $l['month'], 'gross' => $l['gross'], 'deducted' => $l['p_tax'], 'recovered' => $l['p_tax'], 'voucher' => $l['voucher'], 'remarks' => ''];
                }
                $ptTotal = (float) array_sum(array_column($rows, 'recovered'));
                $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4, 'gross' => (float) array_sum(array_column($rows, 'gross')), 'deducted' => (float) array_sum(array_column($rows, 'deducted')), 'recovered' => $ptTotal];
                $spec += ['title' => self::head('ptax')[0], 'subtitle' => 'Statement Showing the details of Prof. Tax for '.($p['year'] ? 'Year : '.$p['yearCode'] : 'the month of '.$p['label']).'   '.self::head('ptax')[1],
                    'columns' => [['Sr. No.', 'sr', 'number'], ['Range', 'range'], ['Daily Wagers Name', 'name'], ['Salary Month', 'month'], ['Gross Total of Salary', 'gross', 'money'], ['Deducted Pro. Tax', 'deducted', 'money'], ['Recovered Professional Tax', 'recovered', 'money'], ['Voucher No.', 'voucher'], ['Remarks', 'remarks']], 'rows' => $rows,
                    'after' => ['Rs. '.Format::inr($ptTotal, 0).'/-  In Words: '.$this->words($ptTotal)]];
        }

        return $this->respond($request, $spec);
    }

    // ============================================================================================== reconciliation with the circle
    public function reconciliation(Request $request, string $kind): Response
    {
        $u = $request->user();
        abort_unless($u?->isDivision() && in_array($kind, ['exp', 'receipt', 'certificate', 'forwarding'], true), $u?->isDivision() ? 404 : 403);
        $fy = CurrentFinancialYear::id();
        $fyCode = CurrentFinancialYear::model()->code;
        $startYear = (int) substr($fyCode, 0, 4);
        $month = $this->month($request);
        $w = ExpenditureReport::window($fy, $month);
        $idx = array_search($month, ExpenditureReport::MONTHS, true);
        $labels = array_map(fn ($m, $i) => $m.'-'.substr((string) ($i <= 8 ? $startYear : $startYear + 1), -2), ExpenditureReport::MONTHS, array_keys(ExpenditureReport::MONTHS));

        if (in_array($kind, ['certificate', 'forwarding'], true)) {
            $s = DivisionSetting::forUser($u);
            $o = OfficeProfile::where('user_id', $u->id)->first();
            $address = trim((string) $s->reconciliation_address_gu) ?: ($o?->office_name_gujarati && $o?->office_address ? $o->office_name_gujarati."\n".$o->office_address : config('statutory.letter_address_gu'));

            return response()->view('admin.finance.statutory.reconciliation-letter', ['kind' => $kind, 'address' => $address, 'monthNo' => Carbon::parse($w['start'])->format('m/Y'), 'fy' => $fyCode, 'date' => Carbon::parse($w['end'])->format('d/m/Y'),
                'circle' => $s->circle_name, 'designation' => $o?->officer_designation_gujarati ?: 'નાયબ વન સંરક્ષક', 'officeGu' => $o?->office_name_gujarati ?: config('statutory.letter_office_gu'),
                'back' => route('reports.centre'), 'file' => ($kind === 'certificate' ? 'CertificateReconciliation' : 'ForwardingReconciliation').'_'.$month]);
        }

        $bill = $this->billTypes($request);
        $mode = $this->mode($request);
        $head = ['Year: '.$fyCode, 'Account of month: '.Carbon::parse($w['start'])->format('m/Y'), 'Bill type: '.($mode === 'IFMS' && $bill ? implode(', ', $bill) : $mode)];
        $profEmail = OfficeProfile::where('user_id', $u->id)->value('email');
        $spec = ['kind' => 'recon-'.$kind, 'filename' => ($kind === 'exp' ? 'ReconciliationExp' : 'ReconciliationReceipt').'_'.$month.'_'.str_replace('-', '', $fyCode), 'back' => [route('reports.centre'), 'All reports'], 'landscape' => true, 'head' => [], 'sign' => 'dcf', 'compact' => true, 'blue' => true,
            'filters' => $head, 'nowrap' => ['sr', 'division', 'div_no', 'demand', 'rc', 'code'], 'widths' => array_fill_keys(array_map(fn ($i) => 'm'.$i, range(0, 11)), '11mm') + ['scheme' => '30mm', 'object' => '24mm'],
            'after' => [$kind === 'exp' ? 'Notes:' : 'Note:']];

        $monthCols = [];
        foreach ($labels as $i => $l) {
            $monthCols[] = [$l, 'm'.$i, 'rupee'];
        }

        if ($kind === 'receipt') {
            $s = DivisionSetting::forUser($u);
            $sums = DB::table('cash_accounts')->where('financial_year_id', $fy)->whereNotNull('amount')
                ->where(fn ($q) => $q->whereNull('recovery_type')->orWhere(fn ($w) => $w->where('recovery_type', 'not like', '%પોઝીટ%')->where('recovery_type', 'not like', '%deposit%')))->groupBy('cash_account_month')->selectRaw('cash_account_month m, SUM(amount) a')->pluck('a', 'm');
            $row = ['sr' => 1, 'head' => config('statutory.heads.receipt'), 'circle' => $s->circle_name ?: '', 'div_no' => config('statutory.recon_division_no')];
            $total = 0.0;
            foreach ($labels as $i => $l) {
                $row['m'.$i] = $i <= $idx ? (float) ($sums[$l] ?? 0) : 0.0;
                $total += $row['m'.$i];
            }
            $row['grand'] = $total;
            $tot = ['_class' => 'grand-total-row', '_label' => 'Total:', '_span' => 4] + array_combine(array_column($monthCols, 1), array_map(fn ($c) => $row[$c[1]], $monthCols)) + ['grand' => $total];

            return $this->respond($request, $spec + ['title' => 'Departmental Receipt', 'subtitle' => 'Year: '.$fyCode.'   Account of month '.Carbon::parse($w['start'])->format('m/Y'),
                'columns' => array_merge([['Sr. No.', 'sr', 'number'], ['Head', 'head'], ['Name of Circle', 'circle'], ['Division No.', 'div_no']], $monthCols, [['Grand Total', 'grand', 'rupee']]), 'rows' => [$row, $tot], 'note' => 'Receipts = the recoveries remitted by challan (cash account) other than forest deposits, which are not receipts.'.($s->circle_name ? '' : ' The name of the circle is blank: fill it in Division settings.')]);
        }

        // expenditure by month: treasury-approved payable per scheme and object head, April up to the chosen month
        $cfg = config('form53');
        $perMonth = [];
        foreach (ExpenditureReport::MONTHS as $i => $m) {
            if ($i <= $idx) {
                foreach (ExpenditureReport::codeRows($fy, $m, $mode, $mode === 'IFMS' ? $bill : []) as $r) {
                    if ($r->c_exp != 0) {
                        $key = explode(' ', (string) $r->operating_head)[0];
                        $map = $cfg['schemes'][$r->scheme] ?? null;
                        $sub = $map ? $map[2] : $r->scheme;
                        $code = $map ? $map[3] : '';
                        $leaf = trim($r->object_code.' '.trim(preg_replace('/^\d+\s*-?\s*/', '', (string) $r->description)));
                        $perMonth[$key][$sub]['code'] = $code;
                        $perMonth[$key][$sub]['rank'] = $map ? array_search($r->scheme, array_keys($cfg['schemes']), true) : 1000;
                        $perMonth[$key][$sub]['leaves'][$r->object_code][$i] = ($perMonth[$key][$sub]['leaves'][$r->object_code][$i] ?? 0) + $r->c_exp;
                        $perMonth[$key][$sub]['names'][$r->object_code] = $leaf;
                    }
                }
            }
        }
        $rows = [];
        $grand = array_fill(0, 12, 0.0);
        $sr = 0;
        $monthsOf = fn (array $by) => array_map(fn ($i) => (float) ($by[$i] ?? 0), range(0, 11));
        $put = function (array $by) {
            $r = [];
            foreach (range(0, 11) as $i) {
                $r['m'.$i] = (float) ($by[$i] ?? 0);
            }
            $r['supp'] = 0.0;
            $r['grand'] = array_sum($r) - $r['supp'];

            return $r;
        };
        foreach ($cfg['order'] as $key) {
            if (empty($perMonth[$key])) {
                continue;
            }
            $dm = $cfg['demands'][$key];
            $demandTot = array_fill(0, 12, 0.0);
            $subs = $perMonth[$key];
            uasort($subs, fn ($a, $b) => $a['rank'] <=> $b['rank']);
            foreach ($subs as $subName => $s) {
                $subTot = array_fill(0, 12, 0.0);
                ksort($s['leaves'], SORT_NATURAL);
                $first = true;
                foreach ($s['leaves'] as $obj => $by) {
                    $rows[] = ['sr' => $first ? ++$sr : null, 'division' => $first ? config('statutory.recon_division_name') : '', 'div_no' => $first ? config('statutory.recon_division_no') : '', 'demand' => $first ? $key : '', 'rc' => $first ? (str_starts_with($key, '4') ? 'CAPITAL' : 'REVENUE') : '',
                        'scheme' => $first ? $subName : '', 'code' => $first ? $s['code'] : '', 'object' => $s['names'][$obj]] + $put($by);
                    $first = false;
                    foreach ($by as $i => $a) {
                        $subTot[$i] += $a;
                        $demandTot[$i] += $a;
                        $grand[$i] += $a;
                    }
                }
                if (count($s['leaves']) > 1) {
                    $rows[] = ['_class' => 'subtotal-row', '_label' => 'Total of '.$subName, '_span' => 8] + $put($subTot);
                }
            }
            $rows[] = ['_class' => 'subtotal-row', '_label' => 'Total of '.$key, '_span' => 8] + $put($demandTot);
        }
        $rows[] = ['_class' => 'grand-total-row', '_label' => 'Grand Total', '_span' => 8] + $put($grand);
        $cols = array_merge([['Sr. No.', 'sr', 'number'], ['Name of Division', 'division'], ['Division No.', 'div_no'], ['Major Head / Demand No.', 'demand'], ['REVENUE / CAPITAL', 'rc'], ['Name of Scheme', 'scheme'], ['Code', 'code'], ['Object Head', 'object']],
            $monthCols, [[ExpenditureReport::MONTHS[11].'-'.substr((string) ($startYear + 1), -2).' (s)', 'supp', 'rupee'], ['Total', 'grand', 'rupee']]);

        return $this->respond($request, $spec + ['title' => 'Departmental Expenditure', 'subtitle' => 'Year: '.$fyCode.'   Account of month: '.Carbon::parse($w['start'])->format('m/Y').($profEmail ? '   Email.: '.$profEmail : '').'   D-36', 'columns' => $cols, 'rows' => $rows,
            'note' => 'Expenditure = payable amount of treasury-approved vouchers in each month. The supplementary-March column is not recorded separately and shows nil.']);
    }

    // ============================================================================================== bill tracking
    public function billTracking(Request $request): Response
    {
        $u = $request->user();
        abort_unless($u?->isDivision(), 403);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $w = ExpenditureReport::window($fy, $month);
        $heads = DB::table('budget_codes')->where('financial_year_id', $fy)->pluck('operating_head', 'budget_code');
        $v = Voucher::query()->forYear($fy)->whereIn('range_id', $u->unitIds())->where('treasury_status', 'Approved')->whereNotNull('advice_no')
            ->where(fn ($q) => $q->whereBetween('treasury_approval_date', [$w['start'], $w['end']])->orWhere(fn ($q2) => $q2->whereNull('treasury_approval_date')->where('treasury_approval_month', $month)))->orderBy('advice_no')->get();
        $rows = [];
        $sum = ['gross' => 0.0, 'tds' => 0.0, 'gst' => 0.0, 'ls' => 0.0, 'nps' => 0.0, 'gpf' => 0.0, 'ptax' => 0.0, 'net' => 0.0];
        foreach ($v->groupBy('advice_no') as $list) {
            $f = $list->first();
            $line = ['sr' => count($rows) + 1, 'bill_no' => $this->billNo($f), 'type' => $f->other_details_of_advice ?: trim($f->ifms_bill_type.' - '.$list->pluck('scheme')->filter()->unique()->implode(', '), ' -'), 'edp' => $list->pluck('edp_code')->filter()->unique()->implode(', '),
                'bill_date' => $f->advice_date, 'major' => $list->map(fn ($x) => substr((string) ($heads[$x->budget_code] ?? ''), 0, 4))->filter()->unique()->implode(', '), 'voucher_no' => $f->treasury_voucher_no, 'voucher_date' => $f->treasury_approval_date,
                'gross' => (float) $list->sum('payable_total_amount'), 'tds' => (float) $list->sum('tds'), 'gst' => (float) $list->sum(fn ($x) => (float) $x->deduction_sgst + (float) $x->deduction_cgst + (float) $x->deduction_igst), 'ls' => (float) $list->sum('deduction_labour_cess'),
                'nps' => (float) $list->sum('cpf'), 'gpf' => (float) $list->sum('gpf'), 'ptax' => (float) $list->sum('p_tax'), 'epay' => $f->epayment_code];
            $line['net'] = (float) $list->sum('net_amount') + $line['gst'];
            foreach ($sum as $k => $_) {
                $sum[$k] += $line[$k];
            }
            $rows[] = $line;
        }
        $rows[] = ['_class' => 'grand-total-row', '_label' => 'Total', '_span' => 8] + $sum;
        $label = Carbon::parse($w['start'])->format('F Y');

        return $this->respond($request, ['kind' => 'bill-tracking', 'filename' => 'BillTracking_'.$month.'_'.str_replace('-', '', CurrentFinancialYear::model()->code), 'back' => [route('reports.centre'), 'All reports'], 'landscape' => true, 'head' => [], 'sign' => 'none',
            'title' => $label.' Bill Posting Details', 'compact' => true, 'nowrap' => ['epay', 'voucher_no', 'bill_no', 'edp'], 'filters' => ['Bills whose treasury approval fell in '.$label],
            'columns' => [['Sr. No.', 'sr', 'number'], ['Bill No', 'bill_no'], ['Bill Type', 'type'], ['EDP Code', 'edp'], ['Bill Date', 'bill_date', 'date'], ['Major Head', 'major'], ['Voucher No', 'voucher_no'], ['Voucher Date', 'voucher_date', 'date'],
                ['Gross Amount (in Rs.)', 'gross', 'money'], ['TDS', 'tds', 'money'], ['GST', 'gst', 'money'], ['L.S', 'ls', 'money'], ['NPS', 'nps', 'money'], ['G.P.F', 'gpf', 'money'], ['P.Tax', 'ptax', 'money'], ['Net Amount (+GST) E Payment', 'net', 'money'], ['e-Payment Code', 'epay']],
            'rows' => $rows]);
    }

    // ============================================================================================== Form 53 cash account
    /**
     * Form No. 53 (State Accounts) cash account of the month: certificate, cover with the list of statements, receipt side and debit side.
     * Expenditure by demand = payable of the treasury-approved vouchers of the month; recoveries (labour cess, P.Tax, GPF, insurance, income tax) are what the vouchers deducted;
     * "cheques issued" = expenditure less those recoveries; forest revenue / deposits and the remittance into the treasury come from the cash account (challan) entries of the month.
     */
    public function cashAccount(Request $request)
    {
        $u = $request->user();
        abort_unless($u?->isDivision(), 403);
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $w = ExpenditureReport::window($fy, $month);
        $mode = $this->mode($request);
        $bill = $mode === 'IFMS' ? $this->billTypes($request) : [];
        $v = MonthlyReportData::vouchers($fy, $w['start'], $w['end'], $mode, $bill, [$month]);
        $label = Carbon::parse($w['start'])->format('M-y');
        $cash = DB::table('cash_accounts')->where('financial_year_id', $fy)->where('cash_account_month', $label)->whereNotNull('amount')->get(['recovery_type', 'amount']);
        $isDeposit = fn ($t) => str_contains((string) $t, 'પોઝીટ') || stripos((string) $t, 'deposit') !== false;
        $revenue = (float) $cash->reject(fn ($r) => $isDeposit($r->recovery_type))->sum('amount');
        $deposit = (float) $cash->filter(fn ($r) => $isDeposit($r->recovery_type))->sum('amount');
        $sum = fn (string $c) => (float) $v->sum($c);
        $rec = ['lc' => $sum('deduction_labour_cess'), 'pt' => $sum('p_tax'), 'gpf' => $sum('gpf'), 'ins' => $sum('group_insurance'), 'it' => $sum('tds')];
        $byDemand = [];
        foreach ($v as $r) {
            if (preg_match('#^(\d{4})/(\d+)#', (string) $r->operating_head, $m)) {
                $byDemand[(int) $m[2]][$m[1]] = ($byDemand[(int) $m[2]][$m[1]] ?? 0) + (float) $r->payable_total_amount;
            }
        }
        $expenditure = (float) array_sum(array_map('array_sum', $byDemand));
        $cheques = $expenditure - array_sum($rec);
        $ob = 0.0;
        $receipts = [['Cash Balance brought forward  O.B.', $ob, ''], ['Forest Revenue', $revenue, '0406 01 800 05 00 F2 00'], ['Labour Cess', $rec['lc'], '0230 00 106 04 00 00 00'], ['Professional Tax', $rec['pt'], '0028 00 107 01'],
            ['General Provident Fund (class-iv) PF Rozamdar Employee', $rec['gpf'], '9533'], ['Insurance Fund', $rec['ins'], '9581 8011 00 00 100 12 4 00'], ['Income Tax', $rec['it'], '8658 00 112 00 0'], ['Forest Deposit', $deposit, '8443 00 109 00'],
            ['Forest Advance Recovered', 0.0, '8550 00 101 00'], ['Forest Cheques Issued (New- E-Payment)', $cheques, '8782 00 103 12'], ['Inter Departmental Transfer (New- 0406)', 0.0, '8782 00 103 13'], ['Inter Divisional Transfer (New- 0406)', 0.0, '8782 00 103 14']];
        $receiptTotal = (float) array_sum(array_column($receipts, 1));
        $debits = [];
        foreach ([26, 96, 95] as $d) {
            $rows = array_filter(['4406' => $byDemand[$d]['4406'] ?? 0, '2406' => $byDemand[$d]['2406'] ?? 0], fn ($a) => $a > 0);
            foreach ($rows as $major => $a) {
                $debits[] = ['kind' => 'subline', 'text' => $d.' Demand No. '.$major, 'amount' => $a, 'head' => ''];
            }
            if ($rows) {
                $debits[] = ['kind' => 'total', 'text' => 'Total of :'.$d, 'amount' => (float) array_sum($rows), 'head' => ''];
            }
        }
        $remit = $revenue + $deposit;
        $closing = $receiptTotal - $expenditure - $remit;
        array_push($debits, ['kind' => 'line', 'text' => 'Refund of Forest Deposit', 'amount' => 0.0, 'head' => '8443 00 109 00'], ['kind' => 'line', 'text' => 'Forest Advance', 'amount' => 0.0, 'head' => '8550 00 101 00'],
            ['kind' => 'line', 'text' => 'Remittance into Treasury', 'amount' => $remit, 'head' => '0406 01 800 05 00 F2 00'], ['kind' => 'line', 'text' => 'Cheque Cancelled', 'amount' => 0.0, 'head' => '8782 00 103 12'],
            ['kind' => 'line', 'text' => 'Inter Departmental Transfer (New- 0406)', 'amount' => 0.0, 'head' => '8782 00 103 13'], ['kind' => 'line', 'text' => 'Inter Divisional Transfer (New- 0406)', 'amount' => 0.0, 'head' => '8782 00 103 14'],
            ['kind' => 'line', 'text' => 'Cash Balance', 'amount' => $closing, 'head' => '']);
        $no = 0;
        foreach ($debits as &$d) {
            $d['no'] = in_array($d['kind'], ['line', 'subline'], true) ? ++$no : '';
        }
        unset($d);
        $debitTotal = $expenditure + $remit + $closing;
        if ($format = ListTools::exportFormat($request)) {
            $exportRows = [['side' => 'RECEIPT SIDE', 'no' => '', 'particular' => 'FORM No. 53 (Receipt Side)', 'inner' => '', 'amount' => '', '_class' => 'total']];
            foreach ($receipts as $i => [$text, $amount, $head]) {
                $exportRows[] = ['side' => 'Receipt', 'no' => $i + 1, 'particular' => trim($head.' '.$text), 'inner' => '', 'amount' => (float) $amount];
            }
            $exportRows[] = ['side' => 'Receipt', 'no' => '', 'particular' => 'TOTAL...', 'inner' => '', 'amount' => $receiptTotal, '_class' => 'total'];
            $exportRows[] = ['side' => 'DEBIT SIDE', 'no' => '', 'particular' => 'FORM No. 53 (Debit Side)', 'inner' => '', 'amount' => '', '_class' => 'total'];
            foreach ($debits as $row) {
                $exportRows[] = [
                    'side' => 'Debit',
                    'no' => $row['no'],
                    'particular' => trim($row['head'].' '.$row['text']),
                    'inner' => $row['kind'] === 'subline' ? (float) $row['amount'] : ($row['kind'] === 'total' ? (float) $row['amount'] : ''),
                    'amount' => $row['kind'] === 'subline' ? '' : (float) $row['amount'],
                    '_class' => $row['kind'] === 'total' ? 'subtotal' : null,
                ];
            }
            $exportRows[] = ['side' => 'Debit', 'no' => '', 'particular' => 'TOTAL...', 'inner' => '', 'amount' => $debitTotal, '_class' => 'total'];

            return ListTools::export($format, 'Form No. 53 Cash Account', [
                ['Side', 'side'], ['No.', 'no', 'number'], ['Particular', 'particular'], ['Sub-Amount Rs.', 'inner', 'money'], ['Amount Rs.', 'amount', 'money'],
            ], $exportRows, ["Month: ".Carbon::parse($w['start'])->format('F-Y')." | FY ".CurrentFinancialYear::model()->code." | Mode: $mode"], "Form-53_CashAccount_{$month}_".CurrentFinancialYear::model()->code);
        }
        $set = DivisionSetting::forUser($u);
        $prof = OfficeProfile::where('user_id', $u->id)->first();

        return response()->view('admin.finance.statutory.cash-account', ['month' => Carbon::parse($w['start'])->format('F-Y'), 'last' => Carbon::parse($w['end'])->format('d/m/Y'), 'fy' => CurrentFinancialYear::model()->code, 'receipts' => $receipts, 'receiptTotal' => $receiptTotal,
            'debits' => $debits, 'debitTotal' => $debitTotal, 'office' => $this->office($request), 'district' => $set->district_name ?: ($prof?->district ?: ''), 'circle' => $set->circle_name, 'phone' => $set->phone_no ?: $prof?->phone, 'fax' => $set->fax_no,
            'back' => route('reports.centre'), 'short' => config('statutory.recon_division_name'), 'note' => 'The opening balance is not recorded in the data (nil). Forest revenue and deposits are the challan entries of the Cash Account for the month.']);
    }

    // ============================================================================================== reports centre
    public function centre(Request $request)
    {
        abort_unless($request->user()?->isDivision(), 403);

        // the reports centre, the live reports and the statements are one page now; old links and bookmarks land there
        return redirect()->route('reports.index', $request->query());
    }

    // ============================================================================================== shared pieces
    /** Spec -> the print page, or Excel / CSV. */
    private function respond(Request $request, array $spec): Response
    {
        $o = $this->office($request);
        $spec += ['head' => [], 'sign' => 'dcf', 'after' => [], 'subtitle' => null, 'landscape' => false, 'meta' => [], 'numbering' => false, 'note' => null, 'compact' => false, 'filters' => [], 'verify_name' => null];
        if ($format = ListTools::exportFormat($request)) {
            $cols = array_map(fn ($c) => [$c[0], $c[1], ($c[2] ?? 'text') === 'rupee' ? 'money' : ($c[2] ?? 'text')], $spec['columns']);
            $rows = array_map(function ($r) use ($spec) {
                if (isset($r['_label'])) {
                    $r[$spec['columns'][max(0, ($r['_span'] ?? 1) - 1)][1]] = $r['_label'];
                }

                return $r;
            }, $spec['rows']);
            $lines = array_merge([$spec['subtitle']], array_map(fn ($k, $x) => $k.': '.$x, array_keys($spec['meta']), $spec['meta']), $spec['filters'], $spec['after'] ?? []);

            return ListTools::export($format, $spec['title'], $cols, $rows, array_values(array_filter($lines, fn ($x) => $x !== null && $x !== '')), $spec['filename']);
        }

        return response()->view('admin.finance.statutory.doc', ['spec' => $spec, 'office' => $o]);
    }

    /** Office particulars for the letterhead and signature, from the Division settings / office profile with the printed defaults. */
    private function office(Request $request): array
    {
        $u = $request->user();
        $s = DivisionSetting::forUser($u);
        $p = OfficeProfile::where('user_id', $u->id)->first();

        return ['title' => config('statutory.office_title'), 'signature' => config('statutory.signature'), 'contact' => $s->accountant_name, 'contact_mobile' => $s->accountant_mobile ?: $p?->mobile, 'office_phone' => $s->phone_no ?: $p?->phone,
            'officer' => $p?->officer_name, 'cardex' => $s->cardex_no, 'ddo' => $p?->ddo_code, 'tan' => $p?->tan_no, 'email' => $s->official_email ?: $p?->email, 'phone' => $s->phone_no ?: $p?->phone, 'mobile' => $p?->mobile,
            'office_long' => $p?->office_name ?: 'Office of Dy. Conservator of Forests, Social Forestry Division (N) S.K, Himatnagar', 'address' => $p?->office_address, 'taluka' => $p?->taluka, 'district' => $s->district_name ?: $p?->district, 'pin' => $p?->pincode];
    }

    private static function head(string $key): array
    {
        return config('statutory.heads.'.$key);
    }

    private function words(float $amount): string
    {
        $paise = (int) round(abs($amount) * 100);

        return 'Rupees '.AmountInWords::number(intdiv($paise, 100)).($paise % 100 ? ' and '.AmountInWords::number($paise % 100).' Paise' : '').' Only';
    }

    private function billNo(object $v): string
    {
        return (string) (strtok((string) $v->bill_register_no, '/') ?: $v->advice_no);
    }

    private function month(Request $request): string
    {
        $m = $request->query('month');

        return in_array($m, ExpenditureReport::MONTHS, true) ? $m : (ExpenditureReport::latestApprovedMonth(CurrentFinancialYear::id()) ?? 'Apr');
    }

    private function mode(Request $request): string
    {
        $m = $request->query('payment_mode', 'IFMS');

        return in_array($m, ['IFMS', 'SNA', 'PFMS', 'ALL'], true) ? $m : 'IFMS';
    }

    /** @return array<int, string> the chosen IFMS bill types (both when none is chosen) */
    private function billTypes(Request $request): array
    {
        $b = array_values(array_intersect((array) $request->query('bill_types', []), self::BILL_TYPES));

        return $b;
    }

    /** The approved vouchers of the chosen month (scope=month) or of the year up to that month (scope=year), and the labels the heading needs. */
    private function periodVouchers(Request $request): array
    {
        $fy = CurrentFinancialYear::id();
        $month = $this->month($request);
        $year = $request->query('scope') === 'year';
        $w = ExpenditureReport::window($fy, $month);
        $code = CurrentFinancialYear::model()->code;
        $idx = array_search($month, ExpenditureReport::MONTHS, true);
        $from = $year ? ((int) substr($code, 0, 4)).'-04-01' : $w['start'];
        $names = $year ? array_slice(ExpenditureReport::MONTHS, 0, ($idx === false ? 0 : $idx) + 1) : [$month];
        $mode = $this->mode($request);
        $bill = $mode === 'IFMS' ? $this->billTypes($request) : [];
        $v = MonthlyReportData::vouchers($fy, $from, $w['end'], $mode, $bill, $names);
        $label = strtoupper($month).' : '.Carbon::parse($w['start'])->format('Y');
        $yearCode = substr($code, 2, 5);

        return [$v, ['year' => $year, 'label' => $label, 'yearCode' => $yearCode, 'file' => ($year ? 'Yearly_' : 'Month_').$month.'_'.str_replace('-', '', $code),
            'lines' => [($year ? 'April up to '.$month : 'Month '.$month).' - financial year '.$code, 'Payment mode: '.($mode === 'ALL' ? 'All' : $mode).($bill ? ' ['.implode(', ', $bill).']' : '')]]];
    }

    private function gstCols(): array
    {
        return [['Sr. No.', 'sr', 'number'], ['Range', 'range'], ['Party Name', 'party'], ['GST No.', 'gst_no'], ['Amount (Approved Rate)', 'amount', 'money'], ['SGST', 'sgst', 'money', 'Recovery of GST'], ['CGST', 'cgst', 'money', 'Recovery of GST'],
            ['IGST', 'igst', 'money', 'Recovery of GST'], ['TOTAL GST', 'total', 'money', 'Recovery of GST']];
    }

    private function tdsCols(string $amountLabel): array
    {
        return [['Sr. No.', 'sr_no', 'number'], ['Party Name', 'party_name'], ['Resident', 'resident'], ['Particular', 'particular'], ['Taxable Amount', 'taxable', 'money'], ['PAN Number', 'pan'], [$amountLabel, 'amount', 'money'], ['Voucher No.', 'voucher_no'], ['Note', 'note']];
    }

    private function gstInvoiceCols(bool $withVoucher): array
    {
        $c = [['Sr. No.', 'sr', 'number']];
        if ($withVoucher) {
            array_push($c, ['ePayment Code', 'epay'], ['Treasury Voucher No.', 'tvoucher'], ['Treasury Approval Date', 'tdate', 'date']);
        }

        return array_merge($c, [['GST No.', 'gst_no'], ['Party Name', 'party'], ['Invoice Number', 'invoice'], ['Invoice Date', 'invoice_date', 'date'], ['Total Invoice Amount', 'total_invoice', 'money'], ['Taxable Amount', 'taxable', 'money'],
            ['SGST', 'sgst', 'money'], ['CGST', 'cgst', 'money'], ['IGST', 'igst', 'money'], ['Total GST', 'total', 'money']]);
    }

    /**
     * GST invoice rows: ordered by ePayment code (period reports) then GST number, subtotalled per GST number (and per ePayment code when $perEpayment).
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, float>}
     */
    private function gstInvoiceRows(Collection $v, bool $withVoucher, bool $perEpayment = false): array
    {
        $keys = ['total_invoice', 'taxable', 'sgst', 'cgst', 'igst', 'total'];
        $zero = array_fill_keys($keys, 0.0);
        $grand = $zero;
        $rows = [];
        $span = $withVoucher ? 8 : 5;
        $groups = $withVoucher ? $v->sortBy(fn ($r) => str_pad((string) $r->epayment_code, 20, '0', STR_PAD_LEFT).'|'.$r->gst_no)->groupBy(fn ($r) => (string) $r->epayment_code) : collect(['' => $v->sortBy('gst_no')]);
        foreach ($groups as $epay => $list) {
            $epayTot = $zero;
            foreach ($list->groupBy('gst_no') as $gstNo => $inv) {
                $sub = $zero;
                $n = 0;
                foreach ($inv as $r) {
                    $line = ['sr' => ++$n, 'epay' => $r->epayment_code, 'tvoucher' => $r->treasury_voucher_no, 'tdate' => $r->treasury_approval_date, 'gst_no' => $r->gst_no, 'party' => $r->party_name, 'invoice' => $r->bill_no, 'invoice_date' => $r->bill_date,
                        'total_invoice' => (float) $r->payable_total_amount, 'taxable' => (float) ($r->amount_as_per_approved_rate ?? $r->sub_total), 'sgst' => (float) $r->deduction_sgst, 'cgst' => (float) $r->deduction_cgst, 'igst' => (float) $r->deduction_igst];
                    $line['total'] = $line['sgst'] + $line['cgst'] + $line['igst'];
                    foreach ($keys as $k) {
                        $sub[$k] += $line[$k];
                    }
                    $rows[] = $line;
                }
                foreach ($keys as $k) {
                    $epayTot[$k] += $sub[$k];
                    $grand[$k] += $sub[$k];
                }
                $rows[] = ['_class' => 'subtotal-row', '_label' => 'Subtotal of '.$gstNo, '_span' => $span] + $sub;
            }
            if ($perEpayment && $withVoucher) {
                $rows[] = ['_class' => 'subtotal-row', '_label' => 'Subtotal of '.$epay, '_span' => $span] + $epayTot;
            }
        }
        $rows[] = ['_class' => 'grand-total-row', '_label' => 'Grand Total', '_span' => $span] + $grand;

        return [$rows, $grand];
    }

    /**
     * One line per daily-wager salary voucher: salary month (first line of the voucher), GPF / NPS numbers of the register, basic and grade pay of the salary sheet.
     *
     * @return array<int, array<string, mixed>>
     */
    private function salaryLines(Collection $salary, \Closure $unit): array
    {
        if ($salary->isEmpty()) {
            return [];
        }
        $fy = CurrentFinancialYear::id();
        $ids = $salary->pluck('id')->all();
        $labels = DB::table('voucher_items')->whereIn('voucher_id', $ids)->where('line_no', 1)->pluck('sor_code', 'voucher_id');
        $reg = [];
        foreach (DB::table('d_wagers')->where('financial_year_id', $fy)->get(['range_id', 'd_wager_code', 'gpf_no', 'cpf_no']) as $d) {
            $reg[$d->range_id.'|'.$d->d_wager_code] ??= $d;
        }
        // the pay heads typed on the voucher itself; the wage register is only the fallback
        $pay = DB::table('voucher_items')->whereIn('voucher_id', $ids)->whereIn('description', ['Basic Pay', 'Grade Pay'])->get(['voucher_id', 'description', 'amount'])
            ->groupBy('voucher_id')->map(fn ($lines) => $lines->pluck('amount', 'description'));
        $out = [];
        foreach ($salary->sort(fn ($a, $b) => strnatcasecmp($unit($a), $unit($b)) ?: ((int) $a->serial_number <=> (int) $b->serial_number)) as $v) {
            $sheet = MonthlyReportData::salarySheetRow($fy, $v);
            $d = $reg[$v->range_id.'|'.$v->party_code] ?? null;
            $out[] = ['range' => $unit($v), 'name' => $v->party_name, 'month' => $labels[$v->id] ?? '', 'gpf_no' => $d->gpf_no ?? '', 'cpf_no' => $d->cpf_no ?? '', 'basic' => (float) ($pay[$v->id]['Basic Pay'] ?? $sheet->basic_pay ?? 0), 'grade' => (float) ($pay[$v->id]['Grade Pay'] ?? $sheet->grade_pay ?? 0),
                'gpf' => (float) $v->gpf, 'cpf' => (float) $v->cpf, 'p_tax' => (float) $v->p_tax, 'gross' => (float) $v->payable_total_amount, 'voucher' => $v->voucher_no_final];
        }

        return $out;
    }
}
