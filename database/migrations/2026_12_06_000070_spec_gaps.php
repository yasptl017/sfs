<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $t) {
            $t->date('cheque_date')->nullable()->after('cheque_no');
        });

        // ranges are users: ACF assignment and range contact details live on the range's user row
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedBigInteger('acf_user_id')->nullable()->index();
            $t->string('rfo_email')->nullable();
            $t->string('rfo_mobile', 10)->nullable();
            $t->string('acf_jurisdiction')->nullable();
        });

        Schema::table('division_scheme_groups', function (Blueprint $t) {
            $t->boolean('is_active')->default(true);
        });

        Schema::create('districts', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('district_code', 20)->nullable()->unique();   // DBT code
            $t->timestamps();
        });
        Schema::create('talukas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('district_id');
            $t->string('name');
            $t->string('taluka_code', 20)->nullable()->unique();   // DBT code
            $t->timestamps();
            $t->unique(['district_id', 'name']);
        });

        Schema::create('division_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->unique();   // the Division login
            $t->string('division_name')->nullable();
            $t->char('short_code', 3)->nullable();
            $t->string('forestry_type', 30)->nullable();   // Social Forestry | Normal Forestry | Wildlife Forestry
            $t->string('cardex_no', 50)->nullable();
            $t->string('circle_name')->nullable();
            $t->string('district_name')->nullable();
            $t->string('treasury_code', 50)->nullable();
            $t->string('ag_office_code', 50)->nullable();
            $t->string('official_email')->nullable();
            $t->string('phone_no', 30)->nullable();
            $t->string('fax_no', 30)->nullable();
            $t->string('remitter_account_no', 40)->nullable();
            $t->string('remitter_bank_name')->nullable();
            $t->string('remitter_branch_name')->nullable();
            $t->string('dcf_stamp_text', 500)->nullable();
            $t->string('accountant_name')->nullable();
            $t->string('accountant_mobile', 10)->nullable();
            $t->text('reconciliation_address_en')->nullable();
            $t->text('reconciliation_address_gu')->nullable();
            $t->timestamps();
        });

        // districts / talukas from what the data already holds (nothing invented; DBT codes are left for the Division to fill in)
        $codes = DB::table('lookups')->where('list_name', 'District Code')->orderBy('id')->pluck('value')->all();
        $names = DB::table('lookups')->where('list_name', 'District')->orderBy('id')->pluck('value')->all();
        foreach ($names as $i => $name) {
            $name = trim((string) $name);
            if ($name !== '' && ! DB::table('districts')->where('name', $name)->exists()) {
                $code = trim((string) ($codes[$i] ?? ''));
                DB::table('districts')->insert(['name' => $name, 'district_code' => $code !== '' && ! DB::table('districts')->where('district_code', $code)->exists() ? $code : null, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach (['vouchers', 'sf_beneficiaries', 'wl_beneficiaries'] as $table) {
            foreach (DB::table($table)->whereNotNull('district')->whereNotNull('taluka')->where('taluka', '<>', '')->select('district', 'taluka')->distinct()->get() as $r) {
                $d = trim($r->district);
                $districtId = DB::table('districts')->where('name', $d)->value('id')
                    ?? DB::table('districts')->insertGetId(['name' => $d, 'created_at' => now(), 'updated_at' => now()]);
                if (! DB::table('talukas')->where('district_id', $districtId)->where('name', trim($r->taluka))->exists()) {
                    DB::table('talukas')->insert(['district_id' => $districtId, 'name' => trim($r->taluka), 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('division_settings');
        Schema::dropIfExists('talukas');
        Schema::dropIfExists('districts');
        Schema::table('division_scheme_groups', fn (Blueprint $t) => $t->dropColumn('is_active'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['acf_user_id', 'rfo_email', 'rfo_mobile', 'acf_jurisdiction']));
        Schema::table('vouchers', fn (Blueprint $t) => $t->dropColumn('cheque_date'));
    }
};
