<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\PartyRegistration;
use App\Models\RangeLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class PartyRegistrationController extends Controller
{
    /** Percentage fields that feed a voucher's amounts: changing one flags the party's un-advised vouchers. */
    private const MONEY_FIELDS = ['approved_percent', 'deduction_sgst', 'deduction_cgst', 'deduction_igst', 'deduction_labour_cess', 'deposit_deduction', 'tds'];

    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeEntryUnit($request);
        $q = PartyRegistration::query()->where('range_id', $request->user()->id);
        \App\Support\ListTools::search($q, $request, ['party_name', 'party_code', 'round', 'small_description', 'pan_card_no', 'gst_no', 'bank_name', 'account_no', 'ifsc', 'party_mobile_no', 'party_email', 'party_approval_no', 'party_status']);
        \App\Support\ListTools::sort($q, $request, ['sr' => 'serial_number', 'code' => 'party_code', 'name' => 'party_name', 'round' => 'round', 'approved' => 'approved_percent', 'description' => 'small_description',
            'pan' => 'pan_card_no', 'gst' => 'gst_no', 'bank' => 'bank_name', 'tds' => 'tds', 'status' => 'party_status', 'created' => 'created_at'], ['sr', 'desc']);
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            return \App\Support\ListTools::export($format, 'Party registration', [
                ['Sr. no.', 'serial_number', 'number'], ['Party code', 'party_code'], ['Party name', 'party_name'], ['Round', 'round'], ['Approved %', 'approved_percent', 'number'],
                ['Description', 'small_description'], ['PAN', 'pan_card_no'], ['GST', 'gst_no'], ['Bank', 'bank_name'], ['Account no.', 'account_no'], ['IFSC', 'ifsc'], ['Branch', 'branch'],
                ['SGST %', 'deduction_sgst', 'number'], ['CGST %', 'deduction_cgst', 'number'], ['IGST %', 'deduction_igst', 'number'], ['Labour cess %', 'deduction_labour_cess', 'number'],
                ['Deposit deduction %', 'deposit_deduction', 'number'], ['TDS %', 'tds', 'number'], ['Approval no.', 'party_approval_no'], ['Aadhaar no.', 'party_aadhaar_no'],
                ['Mobile', 'party_mobile_no'], ['Email', 'party_email'], ['Address', 'party_address'], ['Status', 'party_status'], ['Created', 'created_at', 'date'],
            ], $q->lazy(1000), \App\Support\ListTools::filterLines($request, ['q' => 'Search']));
        }

        return view('admin.finance.registration.parties.index', ['parties' => $q->paginate(\App\Support\ListTools::perPage($request, 25))->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorizeEntryUnit($request);

        return view('admin.finance.registration.party', [
            'banks' => $this->banks(),
            'rounds' => $this->rounds($request),
            'nextSerial' => $this->nextSerial($request),
            'party' => null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeEntryUnit($request);

        $validated = $this->withAttachments($request, $this->validated($request));
        $validated['range_id'] = $request->user()->id;
        $validated['serial_number'] = $this->nextSerial($request);

        $party = PartyRegistration::query()->create($validated);

        return response()->json([
            'message' => 'Your data is submitted.',
            'party' => $party->toFormArray(),
            'next_serial' => $this->nextSerial($request),
        ]);
    }

    public function edit(Request $request, PartyRegistration $party): View
    {
        $this->authorizeOwnParty($request, $party);

        return view('admin.finance.registration.party', [
            'banks' => $this->banks(),
            'rounds' => $this->rounds($request),
            'nextSerial' => $party->serial_number,
            'party' => $party,
        ]);
    }

    public function update(Request $request, PartyRegistration $party): JsonResponse
    {
        $this->authorizeOwnParty($request, $party);

        $data = $this->withAttachments($request, $this->validated($request, $party), $party);
        $moneyChanged = collect(self::MONEY_FIELDS)->contains(fn ($f) => array_key_exists($f, $data) && round((float) $data[$f], 4) !== round((float) $party->{$f}, 4));
        $party->update($data);
        // a changed percentage makes the figures of this party's not-yet-advised vouchers stale: the entry unit must re-save them
        $flagged = $moneyChanged ? \App\Models\Voucher::where('financial_year_id', $party->financial_year_id)->where('range_id', $party->range_id)
            ->where('party_code', $party->party_code)->whereNull('advice_no')->update(['needs_recalculation' => true]) : 0;

        return response()->json([
            'message' => 'Party details updated successfully.'.($flagged ? " $flagged un-advised voucher(s) of this party are marked 'needs recalculation' - open and re-save them before they go into an advice." : ''),
            'redirect_url' => route('finance.registration.parties.index'),
        ]);
    }

    public function toggleStatus(Request $request, PartyRegistration $party): RedirectResponse
    {
        $this->authorizeOwnParty($request, $party);

        $party->update([
            'party_status' => $party->party_status === 'Active' ? 'Deactive' : 'Active',
        ]);

        return back()->with('status', 'Party status updated successfully.');
    }

    public function destroy(Request $request, PartyRegistration $party): RedirectResponse
    {
        $this->authorizeOwnParty($request, $party);

        Storage::disk('public')->delete(array_filter([$party->approval_attachment, $party->contact_attachment]));
        $party->delete();

        return back()->with('status', 'Party deleted successfully.');
    }

    public function copy(Request $request, int $serialNumber): JsonResponse
    {
        $this->authorizeEntryUnit($request);

        $party = PartyRegistration::query()
            ->where('range_id', $request->user()->id)
            ->where('serial_number', $serialNumber)
            ->firstOrFail();

        $data = $party->toFormArray();
        $data['party_sr_no'] = $this->nextSerial($request);

        return response()->json([
            'party' => $data,
            'next_serial' => $data['party_sr_no'],
        ]);
    }

    private function nextSerial(Request $request): int
    {
        return ((int) PartyRegistration::query()
            ->where('range_id', $request->user()->id)
            ->max('serial_number')) + 1;
    }

    private function authorizeEntryUnit(Request $request): void
    {
        abort_unless($request->user()->isRange() || $request->user()->isDivision(), 403);
    }

    private function authorizeOwnParty(Request $request, PartyRegistration $party): void
    {
        $this->authorizeEntryUnit($request);
        abort_unless($party->range_id === $request->user()->id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PartyRegistration $existing = null): array
    {
        // identity numbers are compared in capitals, without stray spaces
        $request->merge(array_filter(array_map(fn ($v) => is_string($v) ? strtoupper(preg_replace('/\s+/', '', $v)) : $v, $request->only(['pan_card_no', 'gst_no', 'ifsc'])), fn ($v) => $v !== null));
        $taxed = (float) $request->input('deduction_sgst') > 0 || (float) $request->input('deduction_cgst') > 0;
        $validated = $request->validate([
            'party_code' => ['required', 'string', 'max:255'],
            'round' => ['required', Rule::in($this->rounds($request))],
            'approved_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'small_description' => ['nullable', 'string', 'max:255'],
            'party_name' => ['required', 'string', 'max:255'],
            'pan_card_no' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'gst_no' => [$taxed ? 'required' : 'nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'bank_name' => ['required', 'string', Rule::in($this->banks())],
            'account_no' => ['nullable', 'string', 'max:30'],
            'ifsc' => ['nullable', 'string', 'max:255'],
            'branch' => ['nullable', 'string', 'max:255'],
            'deduction_sgst' => ['nullable', 'numeric', 'min:0'],
            'deduction_cgst' => ['nullable', 'numeric', 'min:0'],
            'deduction_igst' => ['nullable', 'numeric', 'min:0'],
            'deduction_labour_cess' => ['nullable', 'numeric', 'min:0'],
            'deposit_deduction' => ['nullable', 'numeric', 'min:0'],
            'tds' => ['nullable', 'numeric', 'min:0'],
            'party_approval_no' => ['nullable', 'string', 'max:255'],
            'approval_attachment' => ['nullable', 'file', 'max:20480'],
            'party_aadhaar_no' => ['nullable', 'digits:12'],
            'party_mobile_no' => ['nullable', 'digits:10'],
            'party_email' => ['nullable', 'email', 'max:255'],
            'contact_attachment' => ['nullable', 'file', 'max:20480'],
            'link_of_doc' => ['nullable', 'url', 'max:255'],
            'party_address' => ['nullable', 'string'],
            'party_status' => ['required', Rule::in(['Active', 'Deactive'])],
        ], [
            'account_no.max' => 'Account no. can be at most 30 characters.',
            'pan_card_no.regex' => 'PAN must look like ABCDE1234F (5 letters, 4 digits, 1 letter).',
            'gst_no.required' => 'GSTIN is required when SGST / CGST is deducted.',
            'gst_no.regex' => 'GSTIN must be 15 characters, e.g. 24ABCDE1234F1Z5.',
            'party_aadhaar_no.digits' => 'Aadhaar number must be exactly 12 digits.',
            'party_mobile_no.digits' => 'Mobile number must be exactly 10 digits (no +91 or leading 0).',
        ]);

        if ($errors = \App\Models\Bank::detailErrors($validated, $existing ? $existing->only(['ifsc']) : [])) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return collect($validated)->map(fn ($value) => $value === '' ? null : $value)->all();
    }

    /** @return array<int, string> */
    private function rounds(Request $request): array
    {
        return RangeLocation::query()
            ->where('range_id', $request->user()->id)
            ->orderBy('round')
            ->pluck('round')
            ->unique()
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $validated
     *  @return array<string, mixed>
     */
    private function withAttachments(Request $request, array $validated, ?PartyRegistration $party = null): array
    {
        foreach (['approval_attachment', 'contact_attachment'] as $field) {
            if (!$request->hasFile($field)) {
                unset($validated[$field]);
                continue;
            }

            if ($party?->{$field}) {
                Storage::disk('public')->delete($party->{$field});
            }
            $validated[$field] = $request->file($field)->store('party-attachments', 'public');
        }

        return $validated;
    }

    /**
     * @return array<int, string>
     */
    /** Hard-coded list + the sheet's own bank list + any bank already used by a record, so no existing party becomes un-saveable. */
    private function banks(): array
    {
        $lookup = \Illuminate\Support\Facades\DB::table('lookups')->where('financial_year_id', \App\Support\CurrentFinancialYear::id())->where('list_name', 'Bank Name')->pluck('value')->all();
        $used = PartyRegistration::query()->whereNotNull('bank_name')->distinct()->pluck('bank_name')->all();

        $managed = \App\Models\Bank::pluck('bank_name')->all();

        return array_values(array_unique(array_merge($this->baseBanks(), $lookup, $used, $managed)));
    }

    private function baseBanks(): array
    {
        return [
            'State Bank of India',
            'Bank of Baroda',
            'Punjab National Bank',
            'Saurashtra Gramin Bank',
            'Allahabad Bank',
            'Axis Bank',
            'Bank of India',
            'Canara Bank',
            'HDFC Bank',
            'ICICI Bank',
            'IDBI Bank',
            'Indian Overseas Bank',
            'Kotak Mahindra Bank',
            'The Co operative Bank of Rajkot',
            'Syndicate Bank',
            'The Saraswat Co operative Bank Ltd',
            'Corporation Bank',
            'Rajkot Nagarik Sahakari Bank Ltd',
            'Union Bank',
            'The Surendranagar Co operative Bank',
            'Indian Bank',
            'Adarsh Co operative Bank',
            'Central Bank of India',
            'Ahemdabad Dist Co operative Bank Ltd',
            'The Surendranagar District Co operative Bank Ltd',
            'BMCB',
            'Baroda Gujarat Gramin Bank',
            'Kukarwada Nagrik Sahkari Bank Ltd',
            'Yes Bank',
            'Union Bank of India',
            'DCB Bank',
            'Cosmos Bank',
            'IndusInd Bank',
            'The Kachchh District Central Co operative Bank Ltd',
            'South Indian Bank',
            'Standard Chartered Bank',
            'AU Small Finance Bank',
            'Federal Bank Limited',
            'Bharat Co operative Bank (Mumbai) Ltd',
            'The Mehsana Urban Co operative Bank Ltd',
            'United Bank of India',
            'Bandhan Bank',
            'Associate Co operative Bank Ltd.',
            'RBL Bank',
            'Party Cheque',
            'D.D.',
            'Bank of Maharashtra',
            'Karur Vysya Bank',
            'Gujarat State Co operative Bank',
            'The Mehsana District Central Co operative Bank Ltd.',
            'SBBP CO-OPERATIVE  BANK LTD.',
            'The Sarvodaya Sahakari Bank Ltd Modasa',
            'The S.k District Central Co operative Bank Ltd',
            'Punjab &  Sind Bank',
            'Himmatnagar Nagarik Sahakari Bank Ltd',
            'The Kalupur Commercial Co operative Bank Ltd',
            'Gujarat Naramda Valley Fertilizer and Chemicals Limited',
            'Gujarat Gramin Bank',
            'The Sarvoday Nagrik Sahkari Bank Ltd',
            'Janata Sahakari Bank Ltd',
            'UCO Bank',
        ];
    }
}

