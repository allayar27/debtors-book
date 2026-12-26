<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Artisan::call('ledger:check') !== 0) {
            throw new RuntimeException('Сверка не пройдена. Выполните ledger:check до переключения.');
        }

        Schema::table('debtors', fn (Blueprint $table) => $table->dropColumn('balance'));
        Log::info('ledger.migration.complete');
    }

    public function down(): void
    {
        $balances = DB::table('transactions')->whereNull('cancelled_at')->groupBy('debtor_id')
            ->select('debtor_id')->selectRaw('SUM(received_amount - pay_amount) AS legacy_balance');

        if ((clone $balances)->havingRaw('ABS(legacy_balance) > 99999999.99')->exists()) {
            throw new RuntimeException('Остаток превышает предел старого поля. Откат остановлен.');
        }
        Schema::table('debtors', fn (Blueprint $table) => $table->decimal('balance', 10, 2)->default(0));
        DB::table('debtors')->joinSub($balances, 'totals', 'totals.debtor_id', '=', 'debtors.id')
            ->update(['debtors.balance' => DB::raw('totals.legacy_balance')]);
    }
};
