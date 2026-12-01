<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Switch role": a division user works as one of its ranges. Every switch (who, which range, from / to, how it ended) and every
 * change made while switched (the request, and the old / new values of each record) is logged. Only the administrator sees the log.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('role_switches')) {
            Schema::create('role_switches', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->restrictOnDelete();      // the division user who switched
                $t->foreignId('range_id')->constrained('users')->restrictOnDelete();     // the range worked as
                $t->timestamp('started_at');
                $t->timestamp('ended_at')->nullable();
                $t->string('end_reason', 30)->nullable();                                // returned / logout / new switch / session expired
                $t->string('ip', 45)->nullable();
                $t->string('user_agent', 255)->nullable();
                $t->timestamps();
                $t->index(['user_id', 'started_at'], 'role_switches_user_started');
                $t->index(['range_id', 'started_at'], 'role_switches_range_started');
            });
        }
        if (! Schema::hasTable('role_switch_changes')) {
            Schema::create('role_switch_changes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('role_switch_id')->constrained('role_switches')->restrictOnDelete();
                $t->timestamp('happened_at');
                $t->string('kind', 10);                     // request / created / updated / deleted
                $t->string('method', 10)->nullable();
                $t->string('route_name', 120)->nullable();
                $t->text('url')->nullable();
                $t->unsignedSmallInteger('status')->nullable();
                $t->string('table_name', 64)->nullable();
                $t->unsignedBigInteger('record_id')->nullable();
                $t->longText('old_values')->nullable();     // JSON
                $t->longText('new_values')->nullable();     // JSON (for a request: the submitted form)
                $t->timestamps();
                $t->index(['role_switch_id', 'happened_at'], 'role_switch_changes_switch');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_switch_changes');
        Schema::dropIfExists('role_switches');
    }
};
