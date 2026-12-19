<?php

namespace App\Support;

use App\Models\BudgetCode;
use App\Models\PartyRegistration;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The wording of Form No. 35, the sorted voucher list and the cash book (credit / debit), built from stored voucher values only.
 */
class VoucherBook
{
    /** Recovery column => [heading phrase, short head printed in the last column of the credit book]. */
    private const RECOVERIES = [
        'gst' => ['જી.એસ.ટી. ની', 'GST'],
        'tds' => ['ઇન્કમટેક્ષની', '9510 I.Tax'],
        'deduction_labour_cess' => ['લેબર સેસની', '9528 L.Cess'],
        'gpf' => ['જી.પી.એફ. ની', '9533 GPF'],
        'cpf' => ['એન.પી.એસ. ની', '9534 NPS'],
        'p_tax' => ['પ્રોફેશનલ ટેક્ષની', '9570 P.Tax'],
        'group_insurance' => ['જૂથ વિમાની', 'Insurance'],
        'deposit_deduction_amount' => ['ડિપોઝીટની', 'Deposit'],
        'other' => ['અન્ય કપાતની', 'Other'],
    ];

    private Collection $codes;

    private Collection $parties;

    public function __construct(private Collection $vouchers, private Collection $rangeNames)
    {
        $this->codes = BudgetCode::query()->whereIn('budget_code', $vouchers->pluck('budget_code')->filter()->unique())->get()->keyBy('budget_code');
        $this->parties = PartyRegistration::query()->whereIn('party_code', $vouchers->pluck('party_code')->filter()->unique())->get()->keyBy(fn ($p) => $p->range_id.'|'.$p->party_code);
    }

    public static function date(mixed $v): string
    {
        return $v ? Carbon::parse($v)->format('d/m/Y') : '';
    }

    /** A number as written inside a sentence: no grouping, no trailing zeros. */
    private static function n(mixed $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 5, '.', ''), '0'), '.');
    }

    private static function gst(Voucher $v): float
    {
        return (float) $v->deduction_sgst + (float) $v->deduction_cgst + (float) $v->deduction_igst;
    }

    public static function receiptHeading(string $monthLabel): string
    {
        return 'માહે - '.$monthLabel.' ના માસીક હિસાબ મુજબ હરાજી, ગુન્હાકામ , એફ.સી.એ. હેઠળ વસુલાત , રેસ્ટહાઉસ રાત્રી રોકાણ , ઈ-ટેન્ડરીંગ ફી તથા લાકડા વાહતુક ફી વિગેરેની વસુલાત જમા લેતા.';
    }

    public function rangeName(Voucher $v): string
    {
        return $this->rangeNames[$v->range_id] ?? 'Division';
    }

    /** @return array<int, string> the paragraphs describing one voucher */
    public function lines(Voucher $v): array
    {
        $join = fn (array $parts) => implode(', ', array_filter($parts, fn ($p) => (string) $p !== ''));
        $party = $this->parties->get($v->range_id.'|'.$v->party_code);
        $tender = $v->entry_type === 'Tender Entry';

        $lines = [$join([
            'Range: '.$this->rangeName($v), $v->round ? 'Round: '.$v->round : '', $v->beat ? 'Beat: '.$v->beat : '', $v->place ? 'Place: '.$v->place : '',
            (float) $v->area_ha ? 'Ha: '.self::n($v->area_ha) : '', $v->bill_no ? 'Bill No.: '.$v->bill_no : '', $v->bill_date ? 'Bill Date.: '.self::date($v->bill_date) : '',
        ])];

        $intro = $tender ? 'ટેન્ડર ની શરતો મુજબ દર્શાવેલ વિગતે ચુકવ્યા.' : ($v->entry_type === 'Bene. Entry' || $v->entry_type === 'WL Bene. Entry' ? 'લાભાર્થીને દર્શાવેલ વિગતે યોજનાની ગાઈડલાઈન મુજબ ચુકવ્યા.' : '');
        $lines[] = $join([$intro, $party?->party_approval_no ? 'Approval No.:- '.$party->party_approval_no : '', (string) $v->description]);

        // pay heads and other lines without a quantity are written together on one line, as "Basic Pay = 14800, ..."
        $priced = $v->items->filter(fn ($i) => $i->quantity !== null && $i->rate !== null);
        $plain = $v->items->reject(fn ($i) => $i->quantity !== null && $i->rate !== null)->filter(fn ($i) => (string) $i->description !== '')
            ->map(fn ($i) => $i->description.($i->amount !== null ? ' = '.self::n($i->amount) : ''))->implode(', ');
        $items = $priced->map(function ($i) {
            $text = (string) $i->description;
            if ($i->quantity !== null && $i->rate !== null) {
                $text .= ', qua. '.self::n($i->quantity).', '.$i->unit.'@ '.self::n($i->rate).' = '.self::n($i->amount);
            }
            if ($i->work_start_date) {
                $text .= ', Dt- '.self::date($i->work_start_date).($i->work_end_date ? ' to '.self::date($i->work_end_date) : '');
            }

            return $text;
        })->filter()->values();
        $lines[] = $join(['Name: '.($v->party_name ?: $v->bene_full_name).($v->account_no ? ' & A/C No.: '.$v->account_no : ''), $items->shift() ?? '']);
        foreach ($items as $item) {
            $lines[] = $item;
        }
        $lines[] = $plain;
        if (trim((string) $v->remarks_by_rfo) !== '') {
            $lines[] = 'Remark: '.$v->remarks_by_rfo;
        }

        $payable = (float) $v->payable_total_amount;
        $lines[] = $join(['Sub Total = '.self::n($v->sub_total ?? $payable),
            $tender ? '[Tender Rate: '.self::n($v->approved_percent ?? 100).'%] Amount as per rate: '.self::n($v->amount_as_per_approved_rate ?? $payable) : '', 'Payable Amount = '.self::n($payable)]);
        $lines[] = $join([$v->epayment_code ? 'ePayment Code: '.$v->epayment_code.($v->treasury_approval_date ? ' ('.self::date($v->treasury_approval_date).')' : '') : '', $v->bill_register_no ? 'Bill Register No.: '.$v->bill_register_no : '']);
        $cuts = [];
        foreach (['SGST' => 'deduction_sgst', 'CGST' => 'deduction_cgst', 'IGST' => 'deduction_igst', 'Labour Cess' => 'deduction_labour_cess', 'TDS' => 'tds', 'GPF' => 'gpf', 'NPS' => 'cpf', 'P.Tax' => 'p_tax',
            'Group Insurance' => 'group_insurance', 'Deposit' => 'deposit_deduction_amount', 'Other' => 'other_deductions'] as $label => $column) {
            if ((float) $v->{$column}) {
                $cuts[] = $label.' = '.self::n($v->{$column});
            }
        }
        $lines[] = ($cuts ? 'Deduction: '.implode(', ', $cuts).', ' : '').'Net Amount: '.self::n($v->net_amount);

        return array_values(array_filter($lines, fn ($l) => $l !== ''));
    }

    /**
     * Vouchers (already in final-number order) under the accounting head they are printed under, and inside it by year, item and model.
     *
     * @return Collection<int, array{head: array<int, string>, scheme: string, total: float, groups: Collection}>
     */
    public function heads(array $schemeGroups, string $yearCode): Collection
    {
        $shortYear = substr($yearCode, 2);

        return $this->vouchers->groupBy(function (Voucher $v) use ($schemeGroups) {
            $code = $this->codes->get($v->budget_code);

            return $this->demandKey($code).'|'.($schemeGroups[$v->scheme] ?? $v->scheme).'|'.($code?->object_code ?? '');
        })->map(function (Collection $list) use ($schemeGroups, $shortYear) {
            $first = $list->first();
            $code = $this->codes->get($first->budget_code);
            $demand = config('form53.demands')[$this->demandKey($code)] ?? null;
            $scheme = config('form53.schemes')[(string) $first->scheme] ?? null;
            $name = $schemeGroups[$first->scheme] ?? (string) $first->scheme;
            $detail = $code?->object_code ? '('.$code->object_code.') '.trim(preg_replace('/^\s*'.preg_quote((string) $code->object_code, '/').'\s*/', '', (string) $code->description)) : '';

            $head = array_values(array_filter([
                $demand ? 'Demand No.: '.$demand['demand_no'] : ($code?->demand_no ? 'Demand No.: '.$code->demand_no : ''),
                'Sector: '.config('form53.sector'),
                'Sub Sector: '.config('form53.sub_sector'),
                $demand ? 'Major Head: '.$demand['major_head'] : ($code?->major_head ? 'Major Head: '.$code->major_head : ''),
                'Sub Major Head: '.config('form53.sub_major_head'),
                $scheme[0] ?? '',
                'Sub Head: '.($scheme[2] ?? $name),
                $detail !== '' ? 'Detail Head: '.$detail : '',
            ]));

            $groups = $list->groupBy(fn (Voucher $v) => 'Year: '.($v->scheme_year ?: $shortYear).'; Item: '.($this->codes->get($v->budget_code)?->item ?: '-').'; Model: '.($v->model ?: '-'));

            return ['head' => $head, 'scheme' => $name, 'total' => (float) $list->sum('payable_total_amount'), 'groups' => $groups];
        })->values();
    }

    private function demandKey(?BudgetCode $code): string
    {
        return preg_match('#^\s*(\d{4}/\d+)#', (string) $code?->operating_head, $m) ? $m[1] : '';
    }

    private function headCode(Voucher $v): string
    {
        $code = $this->codes->get($v->budget_code);

        return HeadCode::parts($v->scheme, $code?->operating_head, $v->class)['code'] ?? (string) $v->budget_code;
    }

    /**
     * Cash book of the month. Credit side: what was paid by e-payment (net) per bill, then every recovery made from those bills,
     * so that it adds up to the payable amounts entered on the debit side.
     *
     * $receipts are the month's Cash Account entries (departmental receipts and deposits); they are credited after the bills, get the
     * voucher numbers that follow the last Simple Receipt number, and are listed again on the debit side.
     *
     * @return array{credit: array<int, array<string, mixed>>, items: array<int, array<int, int>>, receipts: array<int, array<string, mixed>>, total: float} items = voucher id => the credit item numbers it appears in
     */
    public function cashBook(string $monthLabel, ?Collection $receipts = null, string $monthEnd = ''): array
    {
        $rows = [];
        $items = [];
        $no = 0;
        $total = 0.0;
        $add = function (string $date, string $ref, string $text, float $amount, string $side, Collection $list) use (&$rows, &$items, &$no, &$total) {
            $rows[] = ['kind' => 'row', 'date' => $date, 'no' => ++$no, 'ref' => $ref, 'text' => $text, 'amount' => $amount, 'side' => $side];
            $total += $amount;
            foreach ($list as $v) {
                $items[$v->id][] = $no;
            }
        };
        $amountOf = fn (Voucher $v, string $key): float => match ($key) {
            'gst' => self::gst($v),
            // whatever is deducted and not named above, so the two sides always agree
            'other' => round((float) $v->payable_total_amount - (float) $v->net_amount - self::gst($v) - (float) $v->tds - (float) $v->deduction_labour_cess - (float) $v->gpf - (float) $v->cpf
                - (float) $v->p_tax - (float) $v->group_insurance - (float) $v->deposit_deduction_amount, 2),
            default => (float) $v->{$key},
        };

        foreach ($this->vouchers->groupBy(fn (Voucher $v) => Carbon::parse($v->treasury_approval_date ?? $v->advice_date)->format('Y-m-d').'|'.$v->bill_register_no)->sortKeys() as $key => $bill) {
            $date = self::date(explode('|', $key)[0]);
            $rows[] = ['kind' => 'title', 'text' => 'ઇપેમેન્ટ મારફતે ચૂકવણું કર્યું (Bill. No: '.(explode('|', $key, 2)[1] ?: '-').')'];
            $rows[] = ['kind' => 'sub', 'cols' => ['ePayment Code', 'Details']];
            foreach ($bill->groupBy(fn (Voucher $v) => $v->epayment_code.'|'.$this->headCode($v)) as $pay => $list) {
                [$code, $head] = explode('|', $pay, 2);
                $add($date, $code, $head, (float) $list->sum('net_amount'), 'F. ePayment', $list);
            }
            foreach (self::RECOVERIES as $column => [$phrase, $side]) {
                $with = $bill->filter(fn (Voucher $v) => abs($amountOf($v, $column)) > 0.004);
                if ($with->isEmpty()) {
                    continue;
                }
                $rows[] = ['kind' => 'title', 'text' => $column === 'p_tax'
                    ? 'નીચે વિગતે માહે - '.$monthLabel.' ના માસમાં કાયમી મજુરોને ચુકવેલ પગારમાંથી પ્રોફેશનલ ટેક્ષની રકમ વસુલાત કરતા જમા લીધી.'
                    : 'નીચે વિગતે માહે - '.$monthLabel.' ના માસમાં કરેલ કામગીરીના ચુકવણામાંથી '.$phrase.' રકમ વસુલાત કરતા જમા લીધી.'];
                $rows[] = ['kind' => 'sub', 'cols' => ['Vocher Nos.', 'Name / Villege']];
                // contractors: one line per taxpayer (the PAN stays the same when a party has two accounts or its name is typed in two ways);
                // recoveries from wages are always listed one by one
                $wages = in_array($column, ['gpf', 'cpf', 'p_tax', 'group_insurance'], true);
                foreach ($with->groupBy(fn (Voucher $v) => $wages ? 'v'.$v->id : (mb_strtoupper(trim((string) $v->pan_card_no)) ?: mb_strtoupper(trim((string) $v->party_name)).'|'.$v->account_no)) as $list) {
                    $add($date, $list->pluck('voucher_no_final')->filter()->implode(', '), (string) ($list->first()->party_name ?: $list->first()->bene_full_name), (float) $list->sum(fn ($v) => $amountOf($v, $column)), $side, $list);
                }
            }
        }

        $listed = [];
        if ($receipts?->isNotEmpty()) {
            $rows[] = ['kind' => 'title', 'text' => self::receiptHeading($monthLabel)];
            $rows[] = ['kind' => 'sub', 'cols' => ['Vocher Nos.', 'Name / Villege']];
            $voucherNo = (int) $this->vouchers->map(fn (Voucher $v) => preg_match('/^SR-(\d+)$/', (string) $v->voucher_no_final, $m) ? (int) $m[1] : 0)->max();
            $deposit = fn ($r) => str_contains((string) $r->recovery_type, 'ડિપોઝીટ') || stripos((string) $r->recovery_type, 'deposit') !== false;
            foreach ($receipts->sortBy(fn ($r) => [$deposit($r) ? 1 : 0, (string) $r->designation, (int) $r->serial_number]) as $r) {
                $from = implode(' - ', array_filter([(string) $r->designation, (string) $r->round_range]));
                $line = ['date' => $monthEnd, 'no' => ++$no, 'ref' => (string) ++$voucherNo, 'from' => $from, 'text' => (string) $r->details_of_recovery, 'amount' => (float) $r->amount,
                    'side' => $deposit($r) ? '8443- Civil Deposite' : '800- (05) Other Receipts'];
                $rows[] = ['kind' => 'row'] + $line;
                $listed[] = $line;
                $total += $line['amount'];
            }
        }

        return ['credit' => $rows, 'items' => $items, 'receipts' => $listed, 'total' => $total];
    }
}
