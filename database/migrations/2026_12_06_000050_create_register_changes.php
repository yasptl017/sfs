<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // who added / changed / deleted a row of a register (Registers & Rates), with the values before and after
        Schema::create('register_changes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('financial_year_id')->nullable()->index();
            $t->string('register_key', 40);
            $t->unsignedBigInteger('row_id')->nullable();
            $t->string('action', 10);              // created | updated | deleted
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['register_key', 'row_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_changes');
    }
};
