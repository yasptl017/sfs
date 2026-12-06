<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Budget codes whose Major Head / Demand No. were left empty (the 12 Agroforestry-under-RKVY codes) take them from their own
 * operating head ("2406/26 Revenue" -> major head 2406, demand no. 26). Every one of the 270 codes that already had both
 * values agrees with this rule. Only empty values are filled; nothing is overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('budget_codes')->whereNotNull('operating_head')->where(fn ($q) => $q->whereNull('major_head')->orWhereNull('demand_no'))->get(['id', 'operating_head', 'major_head', 'demand_no']) as $b) {
            if (! preg_match('#^\s*(\d+)\s*/\s*(\d+)#', $b->operating_head, $m)) {
                continue;
            }
            DB::table('budget_codes')->where('id', $b->id)->update(['major_head' => $b->major_head ?? $m[1], 'demand_no' => $b->demand_no ?? $m[2]]);
        }
    }

    public function down(): void
    {
        // the filled values are correct data; nothing to undo
    }
};
