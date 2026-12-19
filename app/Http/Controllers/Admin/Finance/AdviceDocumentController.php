<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\OfficeOrderSetting;
use App\Models\OfficeProfile;
use App\Models\Voucher;
use App\Support\AmountInWords;
use App\Support\CurrentFinancialYear;
use App\Support\ListTools;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Printed papers of one advice: the office order (હુકમ) and the Treasury Payment / Range-wise Treasury Payment reports. */
class AdviceDocumentController extends Controller
{
    /** Statutory payment lines of the office order: label, treasury head code, voucher columns that make up the amount. */
    public const STATUTORY = [
        ['Reserve Bank of India - GST', null, ['deduction_sgst', 'deduction_cgst', 'deduction_igst']],
        ['Labour Cess', '9528', ['deduction_labour_cess']],
        ['Income Tax', '9510', ['tds']],
        ['P.Tax', '9570', ['p_tax']],
        ['SD', '9600', ['deposit_deduction_amount']],
        ['GPF', '9533', ['gpf']],
        ['NPS', '9534', ['cpf']],
    ];

    public function officeOrder(Request $request, int $adviceNo): View
    {
        [$vouchers, $first] = $this->load($request, $adviceNo);
        $settings = $this->settings($request);

        $sum = fn (array $cols) => round((float) $vouchers->sum(fn ($v) => collect($cols)->sum(fn ($c) => (float) $v->{$c})), 2);
        $lines = [['label' => 'Party Name - As Per Attach list', 'code' => null, 'amount' => round((float) $vouchers->sum('net_amount'), 2)]];
        foreach (self::STATUTORY as [$label, $code, $cols]) {
            $amount = $sum($cols);
            if ($label === 'Reserve Bank of India - GST' && $settings->gst_challan_display === 'merged_with_party') {
                $lines[0]['amount'] = round($lines[0]['amount'] + $amount, 2);   // GST paid together with the party amount

                continue;
            }
            $lines[] = ['label' => $label, 'code' => $code, 'amount' => $amount];
        }
        // group insurance / other deductions are not statutory heads of this paper but belong to the payable total
        $other = $sum(['group_insurance', 'other_deductions']);
        if ($other != 0.0) {
            $lines[] = ['label' => 'Other deductions', 'code' => null, 'amount' => $other];
        }
        $grand = round((float) $vouchers->sum('payable_total_amount'), 2);
        $opHeads = \App\Models\BudgetCode::query()->whereIn('budget_code', $vouchers->pluck('budget_code')->unique())->pluck('operating_head', 'budget_code');
        $headCodes = $vouchers->map(fn ($v) => \App\Support\HeadCode::parts($v->scheme, $opHeads[$v->budget_code] ?? null, $v->class)['code'] ?? null)->filter()->unique()->values();
        $parties = $vouchers->groupBy(fn ($v) => mb_strtolower(trim((string) ($v->party_name ?: $v->bene_full_name))).'|'.$v->pan_card_no)->map(fn ($g) => ['name' => $g->first()->party_name ?: $g->first()->bene_full_name,
            'taxable' => round((float) $g->sum(fn ($v) => $v->amount_as_per_approved_rate ?? $v->sub_total), 2), 'gross' => round((float) $g->sum('payable_total_amount'), 2), 'ded' => round((float) $g->sum('total_deduction'), 2), 'net' => round((float) $g->sum('net_amount'), 2)])
            ->sortBy(fn ($r) => mb_strtolower((string) $r['name']))->values();

        return view('admin.finance.advices.office-order', ['headCodes' => $headCodes, 'parties' => $parties, 'schemes' => $vouchers->pluck('scheme')->filter()->unique()->values(), 'classes' => $vouchers->pluck('class')->filter()->unique()->values(),
            'partywise' => $request->boolean('partywise'), 'totalDeduction' => round((float) $vouchers->sum('total_deduction'), 2), 'totalNet' => round((float) $vouchers->sum('net_amount'), 2),
            'adviceNo' => $adviceNo, 'first' => $first, 'vouchers' => $vouchers, 'settings' => $settings, 'profile' => OfficeProfile::where('user_id', $request->user()->id)->first(),
            'lines' => $lines, 'grand' => $grand, 'tied' => abs(array_sum(array_column($lines, 'amount')) - $grand) < 0.01, 'words' => AmountInWords::rupees($grand),
            'edp' => $vouchers->groupBy(fn ($v) => $v->edp_code ?: '-')->map(fn ($g) => ['count' => $g->count(), 'amount' => round((float) $g->sum('payable_total_amount'), 2)])->sortKeys(),
            'fy' => CurrentFinancialYear::model()->code,
        ]);
    }

    /** Treasury Payment report of an advice; ?by=range groups it range by range with subtotals. */
    public function treasuryPayment(Request $request, int $adviceNo): View|Response
    {
        [$vouchers, $first] = $this->load($request, $adviceNo);
        $settings = $this->settings($request);
        $byRange = $request->query('by') === 'range';
        $rows = [];
        $sr = 0;
        $unit = fn ($v) => $v->range_id === $request->user()->id ? 'Division' : ($v->range?->name ?? '-');
        $groups = $byRange ? $vouchers->groupBy($unit) : collect(['' => $vouchers]);
        foreach ($groups as $range => $g) {
            foreach ($g as $v) {
                $rows[] = ['kind' => 'voucher', 'sr' => ++$sr, 'range' => $unit($v), 'bill_no' => $v->bill_no, 'party' => $v->party_name, 'pan' => $v->pan_card_no, 'bank' => $v->bank_name, 'ifsc' => $v->ifsc,
                    'account' => (string) $v->account_no, 'branch' => $v->branch, 'payable' => (float) $v->payable_total_amount, 'deduction' => (float) $v->total_deduction, 'net' => (float) $v->net_amount];
            }
            if ($byRange) {
                $rows[] = ['kind' => 'subtotal', 'label' => 'Total '.$range, 'payable' => (float) $g->sum('payable_total_amount'), 'deduction' => (float) $g->sum('total_deduction'), 'net' => (float) $g->sum('net_amount')];
            }
        }
        $gst = round((float) $vouchers->sum(fn ($v) => (float) $v->deduction_sgst + (float) $v->deduction_cgst + (float) $v->deduction_igst), 2);
        if ($gst > 0 && $settings->gst_challan_display === 'separate') {
            $rows[] = ['kind' => 'gst', 'sr' => ++$sr, 'range' => '', 'bill_no' => $first->gst_challan_no ? 'Challan '.$first->gst_challan_no : '', 'party' => 'Reserve Bank of India - GST', 'pan' => '', 'bank' => '', 'ifsc' => '', 'account' => '',
                'payable' => $gst, 'deduction' => 0.0, 'net' => $gst];
        }
        $title = $byRange ? 'Range-wise Treasury Payment Report' : 'Treasury Payment Report';

        if ($format = ListTools::exportFormat($request)) {
            if ($format !== 'pdf') {
                return ListTools::export($format, $title.' advice '.$adviceNo, [
                    ['Sr.', fn ($r) => $r['sr'] ?? '', 'number'], ['Range', fn ($r) => $r['range'] ?? ($r['label'] ?? '')], ['Advice no.', fn ($r) => $r['kind'] === 'subtotal' ? '' : $adviceNo],
                    ['Bill no.', fn ($r) => $r['bill_no'] ?? ''], ['Party name', fn ($r) => $r['party'] ?? ''], ['PAN', fn ($r) => $r['pan'] ?? ''], ['Bank name', fn ($r) => $r['bank'] ?? ''],
                    ['IFSC', fn ($r) => $r['ifsc'] ?? ''], ['Account no.', fn ($r) => $r['account'] ?? ''], ['Payable total', fn ($r) => $r['payable'], 'money'], ['Deductions', fn ($r) => $r['deduction'], 'money'], ['Net amount', fn ($r) => $r['net'], 'money'],
                ], $rows, ['Advice '.$adviceNo.' - '.$first->ifms_bill_type.' - advice date '.$this->date($first->advice_date)]);
            }
        }

        return view('admin.finance.advices.treasury-payment', [
            'adviceNo' => $adviceNo, 'first' => $first, 'rows' => $rows, 'byRange' => $byRange, 'title' => $title, 'settings' => $settings,
            'profile' => OfficeProfile::where('user_id', $request->user()->id)->first(), 'fy' => CurrentFinancialYear::model()->code,
            'totals' => ['payable' => (float) $vouchers->sum('payable_total_amount'), 'deduction' => (float) $vouchers->sum('total_deduction'), 'net' => (float) $vouchers->sum('net_amount') + ($settings->gst_challan_display === 'separate' ? $gst : 0)],
        ]);
    }

    /** Saves the office order / treasury report settings as the division's defaults. */
    public function saveSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isDivision(), 403);
        $d = $request->validate([
            'office_order_header' => ['nullable', 'string', 'max:2000'], 'subject_text' => ['nullable', 'string', 'max:1000'], 'dcf_stamp_text' => ['nullable', 'string', 'max:1000'],
            'recipient_type' => ['sometimes', Rule::in(['account_branch', 'treasury_officer'])], 'dcf_stamp_count' => ['sometimes', Rule::in([1, 2])],
            'account_branch_sign_count' => ['sometimes', Rule::in([0, 1, 2])], 'gst_challan_display' => ['sometimes', Rule::in(['separate', 'merged_with_party'])],
            'remitter_account_no' => ['nullable', 'string', 'max:30'], 'remitter_bank_name' => ['nullable', 'string', 'max:255'], 'remitter_branch_name' => ['nullable', 'string', 'max:255'],
            'accountant_name' => ['nullable', 'string', 'max:255'], 'accountant_mobile' => ['nullable', 'regex:/^[0-9]{10}$/'],
        ]);
        OfficeOrderSetting::updateOrCreate(['user_id' => $request->user()->id], $d);

        return back()->with('status', 'Office order settings saved.');
    }

    // ------------------------------------------------------------------------------------------------ helpers
    private function load(Request $request, int $adviceNo): array
    {
        abort_unless($request->user()?->isDivision(), 403);
        $vouchers = Voucher::query()->visibleTo($request->user())->forYear(CurrentFinancialYear::id())->where('advice_no', $adviceNo)->with('range:id,name')
            ->orderBy('range_id')->orderBy('entry_type')->orderBy('serial_number')->get();
        abort_if($vouchers->isEmpty(), 404);

        return [$vouchers, $vouchers->first()];
    }

    /** Saved settings overridden by any option chosen on the print page (the query string), without saving them. */
    private function settings(Request $request): OfficeOrderSetting
    {
        $s = OfficeOrderSetting::forUser($request->user()->id);
        foreach (['recipient_type' => ['account_branch', 'treasury_officer'], 'dcf_stamp_count' => [1, 2], 'account_branch_sign_count' => [0, 1, 2], 'gst_challan_display' => ['separate', 'merged_with_party']] as $k => $allowed) {
            $v = $request->query($k);
            if ($v !== null && in_array(is_numeric($v) ? (int) $v : $v, $allowed, true)) {
                $s->{$k} = is_numeric($v) ? (int) $v : $v;
            }
        }

        return $s;
    }

    private function date(mixed $d): string
    {
        return $d ? Carbon::parse($d)->format('d-m-Y') : '';
    }
}
