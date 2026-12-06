<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row per Division login: the office details printed on advices, office orders and reports. */
class DivisionSetting extends Model
{
    protected $guarded = [];

    public const FORESTRY_TYPES = ['Social Forestry', 'Normal Forestry', 'Wildlife Forestry'];

    public const FIELDS = ['division_name', 'short_code', 'forestry_type', 'cardex_no', 'circle_name', 'district_name', 'treasury_code', 'ag_office_code', 'official_email', 'phone_no', 'fax_no',
        'remitter_account_no', 'remitter_bank_name', 'remitter_branch_name', 'dcf_stamp_text', 'accountant_name', 'accountant_mobile', 'reconciliation_address_en', 'reconciliation_address_gu'];

    /** The saved row, or (not saved) one pre-filled from the office profile and office-order settings already on file. */
    public static function forUser(User $user): self
    {
        $row = self::where('user_id', $user->id)->first();
        if ($row) {
            return $row;
        }
        $p = OfficeProfile::where('user_id', $user->id)->first();
        $o = OfficeOrderSetting::where('user_id', $user->id)->first();

        return new self(array_filter([
            'user_id' => $user->id, 'division_name' => $p?->office_name, 'district_name' => $p?->district, 'official_email' => $p?->email, 'phone_no' => $p?->phone, 'fax_no' => $p?->fax,
            'remitter_account_no' => $o?->remitter_account_no, 'remitter_bank_name' => $o?->remitter_bank_name, 'remitter_branch_name' => $o?->remitter_branch_name,
            'dcf_stamp_text' => $o?->dcf_stamp_text, 'accountant_name' => $o?->accountant_name, 'accountant_mobile' => $o?->accountant_mobile,
        ], fn ($v) => $v !== null && $v !== ''));
    }
}
