<?php

namespace App\Support;

/**
 * The position of a voucher in the process, as SQL conditions for a vouchers alias (default "v"). Rejected vouchers never count.
 *   entered   = any non-rejected voucher (data entered)
 *   atRange   = not yet received by the Division, no advice
 *   atDivision= received by the Division, no advice yet
 *   rngAdvice = an advice exists although the Division has not marked it received
 *   atTreasury= in an advice and not approved by the treasury
 *   approved  = approved by the treasury (expenditure booked)
 * received_at_division holds 'Received' / 'Not Received' (or NULL): anything but 'Received' means not received.
 */
class VoucherBuckets
{
    public static function entered(string $a = 'v'): string
    {
        return "$a.rejected_reason IS NULL";
    }

    public static function atRange(string $a = 'v'): string
    {
        return "$a.rejected_reason IS NULL AND $a.advice_no IS NULL AND ($a.received_at_division IS NULL OR $a.received_at_division <> 'Received')";
    }

    public static function atDivision(string $a = 'v'): string
    {
        return "$a.rejected_reason IS NULL AND $a.advice_no IS NULL AND $a.received_at_division = 'Received'";
    }

    public static function rngAdvice(string $a = 'v'): string
    {
        return "$a.rejected_reason IS NULL AND $a.advice_no IS NOT NULL AND ($a.received_at_division IS NULL OR $a.received_at_division <> 'Received')";
    }

    public static function atTreasury(string $a = 'v'): string
    {
        return "$a.rejected_reason IS NULL AND $a.advice_no IS NOT NULL AND ($a.treasury_status IS NULL OR $a.treasury_status <> 'Approved')";
    }

    public static function approved(string $a = 'v'): string
    {
        return "$a.treasury_status = 'Approved'";
    }

    /** "SUM(CASE WHEN <cond> THEN payable ELSE 0 END) AS alias" */
    public static function sum(string $cond, string $alias, string $a = 'v'): string
    {
        return "COALESCE(SUM(CASE WHEN $cond THEN $a.payable_total_amount ELSE 0 END), 0) AS $alias";
    }

    /** Aggregate columns shared by the reports: entered, at_range, at_division, rng_advice, at_treasury, approved. */
    public static function selects(string $a = 'v'): string
    {
        return implode(', ', [
            self::sum(self::entered($a), 'entered', $a), self::sum(self::atRange($a), 'at_range', $a), self::sum(self::atDivision($a), 'at_division', $a),
            self::sum(self::rngAdvice($a), 'rng_advice', $a), self::sum(self::atTreasury($a), 'at_treasury', $a), self::sum(self::approved($a), 'approved', $a),
        ]);
    }
}
