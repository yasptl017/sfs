<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Manual monthly figures of the Master00 Summary (per budget code and month): change in pending vouchers, change in requirement, remarks. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('summary_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained()->cascadeOnDelete();
            $table->string('budget_code', 30);
            $table->string('report_month', 3);                       // Apr .. Mar
            $table->decimal('change_in_pending_vouchers', 15, 2)->default(0);
            $table->decimal('change_in_requirement', 15, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['financial_year_id', 'budget_code', 'report_month'], 'summary_entries_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('summary_entries');
    }
};
