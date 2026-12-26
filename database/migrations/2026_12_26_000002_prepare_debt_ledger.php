<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['debtor_id', 'created_at', 'id'], 'ledger_order');
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->uuid('request_key')->nullable();
            $table->char('request_hash', 64)->nullable();
            $table->unique(['user_id', 'request_key']);
        });
    }

    public function down(): void
    {
        if (DB::table('transactions')->whereNotNull('cancelled_at')->exists()) {
            throw new RuntimeException('В журнале есть отменённые операции. Сохраните историю перед откатом.');
        }
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'request_key']);
            $table->dropIndex('ledger_order');
            $table->dropColumn(['cancelled_at', 'revision', 'request_key', 'request_hash']);
        });
    }
};
