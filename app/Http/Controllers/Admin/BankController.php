<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Bank list used by party registration and bank schedules: cheque-issue-to name and the special modes (Party Cheque / D.D.). */
class BankController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isDivision(), 403);
        $q = Bank::query()->orderBy('bank_name');
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('bank_name', 'like', "%$term%")->orWhere('cheque_issue_to', 'like', "%$term%"));
        }

        return view('admin.banks.index', ['banks' => $q->get(), 'modes' => Bank::SPECIAL_MODES]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isDivision(), 403);
        $d = $this->valid($request);
        Bank::create($d);

        return back()->with('status', 'Bank added.');
    }

    public function update(Request $request, Bank $bank): RedirectResponse
    {
        abort_unless($request->user()->isDivision(), 403);
        $bank->update($this->valid($request, $bank));

        return back()->with('status', 'Bank updated.');
    }

    public function destroy(Request $request, Bank $bank): RedirectResponse
    {
        abort_unless($request->user()->isDivision(), 403);
        if (\App\Models\PartyRegistration::where('bank_name', $bank->bank_name)->exists() || \App\Models\Voucher::where('bank_name', $bank->bank_name)->exists()) {
            return back()->withErrors(['bank' => "{$bank->bank_name} is already used by parties or vouchers and cannot be deleted."]);
        }
        $bank->delete();

        return back()->with('status', 'Bank deleted.');
    }

    private function valid(Request $request, ?Bank $bank = null): array
    {
        $d = $request->validate([
            'bank_name' => ['required', 'string', 'max:255', Rule::unique('banks', 'bank_name')->ignore($bank?->id)],
            'cheque_issue_to' => ['nullable', 'string', 'max:255'],
            'special_mode' => ['nullable', Rule::in(Bank::SPECIAL_MODES)],
        ]);
        $d['bank_name'] = trim($d['bank_name']);
        $d['cheque_issue_to'] = trim((string) ($d['cheque_issue_to'] ?? '')) ?: 'THE MANAGER '.mb_strtoupper($d['bank_name']);
        $d['special_mode'] = $d['special_mode'] ?? null ?: null;

        return $d;
    }
}
