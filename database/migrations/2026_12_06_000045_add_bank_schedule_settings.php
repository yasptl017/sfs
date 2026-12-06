<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Remitter and accountant details printed on the bank schedules of SNA advices. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_order_settings', function (Blueprint $t) {
            $t->string('remitter_account_no', 30)->nullable();   // text: keeps leading zeros
            $t->string('remitter_bank_name')->nullable();
            $t->string('remitter_branch_name')->nullable();
            $t->string('accountant_name')->nullable();
            $t->string('accountant_mobile', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('office_order_settings', function (Blueprint $t) {
            $t->dropColumn(['remitter_account_no', 'remitter_bank_name', 'remitter_branch_name', 'accountant_name', 'accountant_mobile']);
        });
    }
};
