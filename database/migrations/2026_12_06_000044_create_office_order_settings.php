<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Settings of the printed office order (હુકમ) and treasury reports: one row per division user. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_order_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->text('office_order_header')->nullable();            // Gujarati address block at the top
            $t->text('subject_text')->nullable();                   // "વિષય" line
            $t->string('recipient_type', 20)->default('account_branch');   // account_branch | treasury_officer
            $t->unsignedTinyInteger('dcf_stamp_count')->default(1);          // 1 or 2
            $t->unsignedTinyInteger('account_branch_sign_count')->default(1); // 0, 1 or 2
            $t->string('gst_challan_display', 20)->default('separate');      // separate | merged_with_party
            $t->text('dcf_stamp_text')->nullable();                 // printed under the signature block of the treasury reports
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_order_settings');
    }
};
