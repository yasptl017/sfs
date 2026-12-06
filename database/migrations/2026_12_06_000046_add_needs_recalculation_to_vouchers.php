<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Set when the party's percentages change after a voucher was entered (un-advised vouchers only): the range must re-save it before it can go into an advice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->boolean('needs_recalculation')->default(false)->after('advice_no')->index();
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex(['needs_recalculation']);
            $table->dropColumn('needs_recalculation');
        });
    }
};
