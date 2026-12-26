<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\TransactionHistory;
use App\Models\Debtor;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionHistoryDatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_date_filters_preserve_month_boundaries_and_local_date_formats(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-01 12:00:00', 'Asia/Tashkent'));

        try {
            $user = User::factory()->create();
            $this->actingAs($user);
            $debtor = Debtor::factory()->for($user)->create();
            $transactions = [];
            foreach (['2026-03-31 23:59:59', '2026-04-01 00:00:00', '2026-04-30 23:59:59', '2026-05-01 00:00:00'] as $date) {
                $transactions[] = Transaction::factory()->create([
                    'user_id' => $user->id,
                    'debtor_id' => $debtor->id,
                    'pay_amount' => '123.45',
                    'transaction_remark' => 'date boundary',
                    'transaction_type' => 'credit',
                    'created_at' => $date,
                ]);
            }

            $this->assertSame('Asia/Tashkent', config('app.timezone'));
            $this->assertSame('01/04/2026 00:00', $transactions[1]->created_at);
            $this->assertSame('01/04/2026', $debtor->created_at);

            Livewire::test(TransactionHistory::class)
                ->call('getCurrentMonthTransactions')
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === [$transactions[1]->id, $transactions[2]->id])
                ->call('getPreviousMonthTransactions')
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->all() === [$transactions[0]->id])
                ->call('getTodayTransactions')
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->all() === [$transactions[1]->id])
                ->call('getYesterdayTransactions')
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->all() === [$transactions[0]->id])
                ->set('from', '2026-04-01')
                ->set('to', '2026-04-30')
                ->call('getBetweenTwoDate')
                ->assertViewHas('transactions', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === [$transactions[1]->id, $transactions[2]->id]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
