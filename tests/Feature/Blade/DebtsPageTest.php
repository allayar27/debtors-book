<?php

namespace Tests\Feature\Blade;

use App\Models\Debtor;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class DebtsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_debts_page_contain_empty_table()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('debts'));
        $response->assertRedirect(route('transaction-history', ['type' => 'credit']));

        $this->get(route('transaction-history', ['type' => 'credit']))->assertSee('Нет операций');
    }


    public function test_debts_page_contain_non_empty_table()
    {
        $user = User::factory()->create();

        Transaction::factory()->create([
            'user_id' => $user->id,
            'debtor_id' => Debtor::factory()->for($user)->create()->id,
            'pay_amount' => 100.00,
            'transaction_remark' => 'debts_remark',
            'transaction_type' => 'credit'
        ]);

        $response = $this->actingAs($user)->get(route('debts'));
        $response->assertRedirect(route('transaction-history', ['type' => 'credit']));

        $this->get(route('transaction-history', ['type' => 'credit']))->assertSee('debts_remark');
    }
}
