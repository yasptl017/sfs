<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\RangeLocation;
use App\Models\WlBeneficiary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WlBeneficiaryController extends Controller
{
    public function index(Request $request): View|\Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeEntryUnit($request);
        $q = WlBeneficiary::query()->where('range_id', $request->user()->id);
        \App\Support\ListTools::search($q, $request, ['full_name', 'wl_bene_code', 'name_gujarati', 'round', 'beat', 'yojana_name', 'mobile_no', 'village', 'taluka', 'district', 'id_no', 'selection_year', 'party_status']);
        \App\Support\ListTools::sort($q, $request, ['sr' => 'serial_number', 'code' => 'wl_bene_code', 'name' => 'full_name', 'round' => 'round', 'beat' => 'beat', 'yojana' => 'yojana_name',
            'village' => 'village', 'taluka' => 'taluka', 'district' => 'district', 'year' => 'selection_year', 'status' => 'party_status', 'created' => 'created_at'], ['sr', 'desc']);
        if ($format = \App\Support\ListTools::exportFormat($request)) {
            return \App\Support\ListTools::export($format, 'WL beneficiaries', [
                ['Sr. no.', 'serial_number', 'number'], ['WL bene. code', 'wl_bene_code'], ['Full name', 'full_name'], ['Name (Gujarati)', 'name_gujarati'], ['Round', 'round'], ['Beat', 'beat'],
                ['Yojana', 'yojana_name'], ['Mobile', 'mobile_no'], ['Gender', 'gender'], ['Address', 'address'], ['PIN', 'pin_code'], ['Category', 'category'], ['Taluka', 'taluka'],
                ['District', 'district'], ['Village', 'village'], ['Survey / block no.', 'survey_block_no'], ['ID type', 'id_type'], ['ID no.', 'id_no'], ['GPS-N', 'gps_n'], ['GPS-E', 'gps_e'],
                ['Selection year', 'selection_year'], ['Remark', 'remark'], ['Status', 'party_status'], ['Created', 'created_at', 'date'],
            ], $q->lazy(1000), \App\Support\ListTools::filterLines($request, ['q' => 'Search']));
        }

        return view('admin.finance.registration.wl-beneficiaries.index', ['beneficiaries' => $q->paginate(\App\Support\ListTools::perPage($request, 25))->withQueryString()]);
    }

    public function create(Request $request): View
    {
        $this->authorizeEntryUnit($request);
        $copy = $request->filled('copy') ? WlBeneficiary::query()->where('range_id', $request->user()->id)->where('serial_number', $request->integer('copy'))->first() : null;

        return view('admin.finance.registration.wl-beneficiaries.form', [
            'beneficiary' => $copy,
            'isCopy' => (bool) $copy,
            'nextSerial' => $this->nextSerial($request),
            'rounds' => $this->rounds($request),
            'selectionYears' => $this->selectionYears(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeEntryUnit($request);
        $data = $this->withAttachments($request, $this->validated($request));
        $data['range_id'] = $request->user()->id;
        $data['serial_number'] = $this->nextSerial($request);
        WlBeneficiary::query()->create($data);

        return redirect()->route('finance.registration.wl-beneficiaries.index')->with('status', 'Your data is submitted.');
    }

    public function edit(Request $request, WlBeneficiary $beneficiary): View
    {
        $this->authorizeOwnBeneficiary($request, $beneficiary);

        return view('admin.finance.registration.wl-beneficiaries.form', [
            'beneficiary' => $beneficiary,
            'isCopy' => false,
            'nextSerial' => $beneficiary->serial_number,
            'rounds' => $this->rounds($request),
            'selectionYears' => $this->selectionYears(),
        ]);
    }

    public function update(Request $request, WlBeneficiary $beneficiary): RedirectResponse
    {
        $this->authorizeOwnBeneficiary($request, $beneficiary);
        $beneficiary->update($this->withAttachments($request, $this->validated($request), $beneficiary));

        return redirect()->route('finance.registration.wl-beneficiaries.index')->with('status', 'WL beneficiary updated successfully.');
    }

    public function toggleStatus(Request $request, WlBeneficiary $beneficiary): RedirectResponse
    {
        $this->authorizeOwnBeneficiary($request, $beneficiary);
        $beneficiary->update(['party_status' => $beneficiary->party_status === 'Active' ? 'Deactive' : 'Active']);

        return back()->with('status', 'Beneficiary status updated successfully.');
    }

    public function destroy(Request $request, WlBeneficiary $beneficiary): RedirectResponse
    {
        $this->authorizeOwnBeneficiary($request, $beneficiary);
        Storage::disk('public')->delete($beneficiary->attachments ?? []);
        $beneficiary->delete();

        return back()->with('status', 'WL beneficiary deleted successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'wl_bene_code' => ['required', 'string', 'max:255'],
            'round' => ['required', Rule::in(array_keys($this->rounds($request)))],
            'beat' => ['required', 'string', 'max:255'],
            'yojana_name' => ['required', Rule::in(['Killing by Wild Animal', 'Open Well', 'Machan'])],
            'full_name' => ['required', 'string', 'max:255'],
            'name_gujarati' => ['nullable', 'string', 'max:255'],
            'mobile_no' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', Rule::in(['Male', 'Female'])],
            'address' => ['nullable', 'string'],
            'pin_code' => ['nullable', 'string', 'max:10'],
            'category' => ['nullable', Rule::in(['Open', 'SEBC', 'SC', 'ST'])],
            'taluka' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:255'],
            'survey_block_no' => ['nullable', 'string', 'max:255'],
            'id_type' => ['nullable', Rule::in(['Aadhar Card', 'Pan Card', 'Voter ID', 'Licence'])],
            'id_no' => ['nullable', 'string', 'max:255'],
            'gps_n' => ['nullable', 'string', 'max:255'],
            'gps_e' => ['nullable', 'string', 'max:255'],
            'gps' => ['nullable', 'string', 'max:255'],
            'selection_year' => ['nullable', Rule::in($this->selectionYears())],
            'remark' => ['nullable', 'string'],
            'link_of_doc' => ['nullable', 'url', 'max:255'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480'],
            'party_status' => ['required', Rule::in(['Active', 'Deactive'])],
        ]);
    }
    /** @param array<string, mixed> $data
     *  @return array<string, mixed>
     */
    private function withAttachments(Request $request, array $data, ?WlBeneficiary $beneficiary = null): array
    {
        if (!$request->hasFile('attachments')) {
            unset($data['attachments']);
            return $data;
        }
        $existing = $beneficiary?->attachments ?? [];
        $newFiles = collect($request->file('attachments'))->map(fn ($file) => $file->store('wl-beneficiary-attachments', 'public'))->all();
        $data['attachments'] = array_values(array_merge($existing, $newFiles));
        return $data;
    }


    /** @return array<string, array<int, string>> */
    private function rounds(Request $request): array
    {
        return RangeLocation::query()->where('range_id', $request->user()->id)->orderBy('round')->get()->groupBy('round')->map(fn ($locations) => $locations->pluck('beat')->unique()->values()->all())->all();
    }

    /** @return array<int, string> */
    private function selectionYears(): array
    {
        $year = (int) now()->format('Y');
        $start = (int) now()->format('n') < 4 ? $year - 1 : $year;
        return collect(range($start - 30, $start + 30))->map(fn (int $value) => sprintf('%d-%02d', $value, ($value + 1) % 100))->sortDesc()->values()->all();
    }

    private function nextSerial(Request $request): int
    {
        return ((int) WlBeneficiary::query()->where('range_id', $request->user()->id)->max('serial_number')) + 1;
    }

    private function authorizeEntryUnit(Request $request): void
    {
        abort_unless($request->user()->isRange() || $request->user()->isDivision(), 403);
    }

    private function authorizeOwnBeneficiary(Request $request, WlBeneficiary $beneficiary): void
    {
        abort_unless(($request->user()->isRange() || $request->user()->isDivision()) && $beneficiary->range_id === $request->user()->id, 403);
    }
}