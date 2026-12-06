<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Models\VoucherVersion;
use App\Support\CurrentFinancialYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Division sends a received voucher back to its range for correction: it becomes "Not Received" again so the range can edit it,
 * and has to be received again afterwards. Only while it has no advice; the reason is kept in the voucher history and shown to the range.
 */
class VoucherUnlockController extends Controller
{
    public function __invoke(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isDivision(), 403);
        abort_unless($voucher->financial_year_id === CurrentFinancialYear::id() && $user->unitIds()->contains($voucher->range_id), 404);
        $d = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Enter the reason for sending the voucher back to the range.']);

        if ($voucher->received_at_division !== 'Received') {
            return back()->withErrors(['reason' => 'This voucher is not marked as received, so there is nothing to unlock.']);
        }
        if ($voucher->advice_no !== null) {
            return back()->withErrors(['reason' => "This voucher is already in advice {$voucher->advice_no}. Delete the advice first - a voucher in an advice cannot be unlocked."]);
        }
        if ($voucher->rejected_reason !== null) {
            return back()->withErrors(['reason' => 'This voucher is rejected.']);
        }

        VoucherVersion::create(['financial_year_id' => $voucher->financial_year_id, 'range_id' => $voucher->range_id, 'entry_type' => $voucher->entry_type, 'serial_number' => $voucher->serial_number, 'voucher_id' => $voucher->id,
            'version_kind' => 'advice:unlocked', 'source_file' => 'division unlock', 'source_rows' => [], 'snapshot' => json_encode(['rows' => [['r' => null, 'c' => ['Received At Division' => 'Received', 'Reason' => $d['reason']]]]], JSON_UNESCAPED_UNICODE),
            'differs_from_live' => true, 'diff_fields' => ['Received At Division']]);
        $voucher->forceFill(['received_at_division' => 'Not Received', 'remark_by_division' => 'Sent back for correction: '.$d['reason']])->save();

        return back()->with('status', 'Voucher sent back to the range for correction. It must be received again after the range re-saves it.');
    }
}
