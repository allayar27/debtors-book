<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\TransactionHistory;
use App\Models\Debtor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaidDebtsTest extends TestCase
{
    use RefreshDatabase;

    public function test_repayment_requires_an_outstanding_debt(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $debtor = Debtor::factory()->for($user)->create();
        $form = Livewire::test(TransactionHistory::class);
        $form->call('start', 'debit')->set('debtorId', $debtor->id)->set('amount', '1234')
            ->call('save')->assertHasErrors('amount');
        $this->assertDatabaseCount('transactions', 0);
        foreach (['credit', 'debit'] as $type) {
            $form->call('start', $type)->set('debtorId', $debtor->id)->set('amount', '1234')->call('save')->assertHasNoErrors();
        }
        $this->assertDatabaseHas('transactions', ['received_amount' => '1234.00', 'transaction_type' => 'debit']);
        $this->assertSame('0.00', Debtor::ledger($user->id)->findOrFail($debtor->id)->remaining);
    }
}
