<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name')->unique();
            $table->string('cheque_issue_to');                     // default "THE MANAGER <BANK NAME>"
            $table->string('special_mode', 20)->nullable();        // 'Party Cheque' / 'D.D.' - these skip account / IFSC / branch
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('range_id')->constrained('users')->cascadeOnDelete();
            $table->string('vehicle_model_name');
            $table->string('vehicle_no', 15)->unique();            // GJ-09-AB-1234
            $table->string('holding_officer')->nullable();
            $table->timestamps();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_id')->nullable()->after('place')->index();
        });

        // the banks already in use: the sheet's own list plus every bank any party or voucher already carries (nothing invented)
        $names = DB::table('lookups')->where('list_name', 'Bank Name')->pluck('value')
            ->merge(DB::table('party_registrations')->whereNotNull('bank_name')->pluck('bank_name'))
            ->merge(DB::table('vouchers')->whereNotNull('bank_name')->distinct()->pluck('bank_name'))
            ->map(fn ($n) => trim((string) $n))->filter()->unique(fn ($n) => mb_strtolower($n))->values();
        foreach ($names as $n) {
            DB::table('banks')->insert(['bank_name' => $n, 'cheque_issue_to' => 'THE MANAGER '.mb_strtoupper($n), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id']);
            $table->dropColumn('vehicle_id');
        });
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('banks');
    }
};
