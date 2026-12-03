<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Opening a new financial year by the administrator, and the yearly subscription fee of the offices.
 *  - financial_years: whether the year needs a paid subscription, until when the grace period runs (default 30 April),
 *    the default fee per office, who opened the year and when. Years that existed before stay free (subscription_required = false).
 *  - subscriptions: one row per payment; scope 'all' (every office), 'division' (the division office and all its ranges)
 *    or 'office' (one range or one division office).
 * Re-runnable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_years', function (Blueprint $t) {
            if (! Schema::hasColumn('financial_years', 'subscription_required')) {
                $t->boolean('subscription_required')->default(false);
            }
            if (! Schema::hasColumn('financial_years', 'grace_until')) {
                $t->date('grace_until')->nullable();
            }
            if (! Schema::hasColumn('financial_years', 'subscription_fee')) {
                $t->decimal('subscription_fee', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('financial_years', 'opened_at')) {
                $t->timestamp('opened_at')->nullable();
            }
            if (! Schema::hasColumn('financial_years', 'opened_by')) {
                $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
                $t->string('scope', 10);                          // all | division | office
                $t->foreignId('office_id')->nullable()->constrained('users')->cascadeOnDelete();   // the division (scope division) or the office (scope office)
                $t->decimal('amount', 12, 2)->nullable();
                $t->date('paid_on')->nullable();
                $t->string('receipt_no', 100)->nullable();
                $t->text('remarks')->nullable();
                $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['financial_year_id', 'scope', 'office_id'], 'subs_year_scope_office');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::table('financial_years', function (Blueprint $t) {
            if (Schema::hasColumn('financial_years', 'opened_by')) {
                $t->dropConstrainedForeignId('opened_by');
            }
            foreach (['subscription_required', 'grace_until', 'subscription_fee', 'opened_at'] as $c) {
                if (Schema::hasColumn('financial_years', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
