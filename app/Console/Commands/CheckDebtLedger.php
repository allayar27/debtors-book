<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CheckDebtLedger extends Command
{
    protected $signature = 'ledger:check';
    protected $description = 'Сверить историю операций и старые остатки без изменения данных';

    public function handle(): int
    {
        try {
            return $this->check();
        } catch (Throwable $error) {
            Log::error('ledger.check.failed', ['exception' => $error::class]);
            $this->error('Сверка не завершена.');
            return self::FAILURE;
        }
    }

    private function check(): int
    {
        $legacy = Schema::hasColumn('debtors', 'balance');
        $cancellations = Schema::hasColumn('transactions', 'cancelled_at');
        $conflicts = 0;
        $count = 0;
        $broken = DB::table('transactions as t')
            ->leftJoin('debtors as d', 'd.id', '=', 't.debtor_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->where(fn ($q) => $q->whereNull('d.id')->orWhereNull('u.id')->orWhereNull('t.created_at'));
        foreach ($broken->pluck('t.id') as $id) {
            $this->error("Операция #$id без связи или даты");
            $conflicts++;
        }

        foreach (DB::table('debtors')->orderBy('id')->cursor() as $debtor) {
            $count++;
            $balance = '0.00';
            $rows = DB::table('transactions')->where('debtor_id', $debtor->id)->orderBy('created_at')->orderBy('id');
            $label = "Владелец #$debtor->user_id, должник #$debtor->id";
            foreach ($rows->cursor() as $row) {
                $valid = match ($row->transaction_type) {
                    'credit' => $row->pay_amount > 0 && $row->received_amount == 0,
                    'debit' => $row->received_amount > 0 && $row->pay_amount == 0,
                    default => false,
                };
                if (!$valid) {
                    $this->error("$label, операция #$row->id с неверным типом или суммой");
                    $conflicts++;
                    continue;
                }
                if ($cancellations && $row->cancelled_at !== null) {
                    continue;
                }
                $balance = bcadd($balance, bcsub($row->pay_amount, $row->received_amount, 2), 2);
                if (bccomp($balance, '0', 2) < 0) {
                    $this->error("$label, переплата после операции #$row->id");
                    $conflicts++;
                }
            }
            if ($legacy && bcadd($balance, $debtor->balance, 2) !== '0.00') {
                $this->error("$label, остаток не совпадает с журналом");
                $conflicts++;
            }
        }
        $operations = DB::table('transactions')->count();
        $this->info("Карточек $count, операций $operations, расхождений $conflicts");
        Log::info('ledger.checked', ['cards' => $count]);
        if ($conflicts) {
            Log::warning('ledger.conflicts', ['count' => $conflicts]);
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
