<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // the Division's default yearly payment limit per party, and the limits it has changed for individual parties
        Schema::create('party_limit_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('financial_year_id');
            $t->unsignedBigInteger('division_id');
            $t->decimal('default_limit', 16, 2)->default(0);   // 0 = no default limit
            $t->timestamps();
            $t->unique(['financial_year_id', 'division_id']);
        });
        Schema::create('party_limits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('financial_year_id');
            $t->unsignedBigInteger('division_id');
            $t->string('party_code', 100);
            $t->string('party_name')->nullable();
            $t->decimal('limit_amount', 16, 2);
            $t->string('remark', 500)->nullable();
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->timestamps();
            $t->unique(['financial_year_id', 'division_id', 'party_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_limits');
        Schema::dropIfExists('party_limit_settings');
    }
};
