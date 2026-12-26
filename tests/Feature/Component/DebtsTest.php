<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\TransactionHistory;
use App\Models\Debtor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DebtsTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_requires_a_contact_and_amount_and_preserves_notes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $debtor = Debtor::factory()->for($user)->create();
        Livewire::test(TransactionHistory::class)->call('start', 'credit')
            ->call('save')->assertHasErrors('debtorId')
            ->set('debtorId', $debtor->id)->call('save')->assertHasErrors('amount')
            ->set('amount', '1234')->set('remark', 'Первая выдача')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id, 'debtor_id' => $debtor->id, 'transaction_type' => 'credit',
            'pay_amount' => '1234.00', 'received_amount' => 0, 'transaction_remark' => 'Первая выдача',
        ]);
    }
}
