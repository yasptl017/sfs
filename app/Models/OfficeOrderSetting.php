<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfficeOrderSetting extends Model
{
    protected $guarded = [];

    public const DEFAULTS = ['recipient_type' => 'account_branch', 'dcf_stamp_count' => 1, 'account_branch_sign_count' => 1, 'gst_challan_display' => 'separate'];

    /** The saved settings of a division user, or the defaults (not saved) when none exist yet. */
    public static function forUser(int $userId): self
    {
        return self::firstOrNew(['user_id' => $userId], self::DEFAULTS);
    }
}
