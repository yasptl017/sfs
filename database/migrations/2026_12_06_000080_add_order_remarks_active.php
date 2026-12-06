<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lc_entries', function (Blueprint $t) {
            $t->string('lc_order_no', 100)->nullable();
            $t->text('remarks')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
        });
        Schema::table('allotments_from_circle', function (Blueprint $t) {
            $t->string('order_no', 100)->nullable();
            $t->text('remarks')->nullable();
        });
        Schema::table('allotments_to_range', fn (Blueprint $t) => $t->string('order_no', 100)->nullable());
        Schema::table('allotment_adjustments', fn (Blueprint $t) => $t->string('order_no', 100)->nullable());
        Schema::table('vehicles', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
        Schema::table('d_wagers', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
    }

    public function down(): void
    {
        Schema::table('d_wagers', fn (Blueprint $t) => $t->dropColumn('is_active'));
        Schema::table('vehicles', fn (Blueprint $t) => $t->dropColumn('is_active'));
        Schema::table('allotment_adjustments', fn (Blueprint $t) => $t->dropColumn('order_no'));
        Schema::table('allotments_to_range', fn (Blueprint $t) => $t->dropColumn('order_no'));
        Schema::table('allotments_from_circle', fn (Blueprint $t) => $t->dropColumn(['order_no', 'remarks']));
        Schema::table('lc_entries', fn (Blueprint $t) => $t->dropColumn(['lc_order_no', 'remarks', 'created_by']));
    }
};
