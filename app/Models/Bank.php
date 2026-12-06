<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    public const SPECIAL_MODES = ['Party Cheque', 'D.D.'];

    protected $fillable = ['bank_name', 'cheque_issue_to', 'special_mode'];

    /** Names of the banks that do not need account number, IFSC or branch (the managed list plus the two built-in modes). */
    public static function specialNames(): array
    {
        return array_values(array_unique(array_merge(self::SPECIAL_MODES, static::query()->whereNotNull('special_mode')->pluck('bank_name')->all())));
    }

    /**
     * Account no., IFSC and branch are required for a normal bank (not for "Party Cheque" / "D.D."), the account number is at most 30 characters
     * and the IFSC has the standard shape. An IFSC the party already had is not re-checked, so old records can still be saved.
     *
     * @param  array<string, mixed>  $d  bank_name, account_no, ifsc, branch
     * @param  array<string, mixed>  $old  the stored values (on update)
     * @return array<string, string> field => message
     */
    public static function detailErrors(array $d, array $old = []): array
    {
        $bank = trim((string) ($d['bank_name'] ?? ''));
        if ($bank === '' || in_array($bank, self::specialNames(), true)) {
            return [];
        }
        $err = [];
        foreach (['account_no' => 'Account no.', 'ifsc' => 'IFSC', 'branch' => 'Branch'] as $f => $label) {
            if (trim((string) ($d[$f] ?? '')) === '') {
                $err[$f] = "$label is required for $bank (only Party Cheque and D.D. need no bank details).";
            }
        }
        if (! isset($err['account_no']) && mb_strlen((string) $d['account_no']) > 30) {
            $err['account_no'] = 'Account no. can be at most 30 characters.';
        }
        $ifsc = strtoupper(preg_replace('/\s+/', '', (string) ($d['ifsc'] ?? '')));
        if (! isset($err['ifsc']) && $ifsc !== strtoupper(preg_replace('/\s+/', '', (string) ($old['ifsc'] ?? ''))) && ! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
            $err['ifsc'] = 'IFSC must be 11 characters like SBIN0001234 (4 letters, a zero, 6 letters or digits).';
        }

        return $err;
    }

    /** "Party Cheque" / "D.D." banks do not need account number, IFSC or branch. */
    public function isSpecial(): bool
    {
        return $this->special_mode !== null;
    }
}
