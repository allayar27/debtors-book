<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\DebtorReport;
use App\Http\Livewire\DebtorHistory;
use App\Http\Livewire\Debtors;
use App\Http\Livewire\Home;
use App\Http\Livewire\TransactionHistory;
use App\Http\Livewire\Users;
use App\Models\Debtor;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotebookIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_sees_only_their_book_across_lists_reports_history_and_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $foreign = Debtor::factory()->for($admin)->create(['name' => 'Foreign Private Debtor', 'phone' => 1234567]);
        Transaction::factory()->create([
            'user_id' => $admin->id, 'debtor_id' => $foreign->id, 'transaction_type' => 'credit',
            'pay_amount' => '987.00', 'transaction_remark' => 'Foreign Private Transaction',
        ]);
        $own = Debtor::factory()->for($user)->create(['name' => 'Own Private Debtor', 'phone' => 7654321]);
        Transaction::factory()->create([
            'user_id' => $user->id, 'debtor_id' => $own->id, 'transaction_type' => 'credit',
            'pay_amount' => '41.00', 'transaction_remark' => 'Own Private Transaction',
        ]);

        $this->actingAs($user);
        foreach (['debtors', 'transaction-history', 'debtor-report'] as $route) {
            $this->get(route($route))->assertOk()->assertDontSee('Foreign Private Debtor')->assertDontSee('Foreign Private Transaction');
        }
        $this->get(route('debtor-history', $foreign->id))->assertNotFound();
        $this->get(route('debtor-history', $own->id))->assertOk()->assertSee('Own Private Transaction');
        Livewire::test(Debtors::class)->assertViewHas('debtors', fn ($rows) => $rows->pluck('id')->all() === [$own->id]);
        Livewire::test(DebtorReport::class)->assertViewHas('debtors', fn ($rows) => $rows->pluck('id')->all() === [$own->id]);
        Livewire::test(TransactionHistory::class)->assertViewHas('transactions', fn ($rows) => $rows->pluck('debtor_id')->all() === [$own->id]);
        Livewire::test(Home::class)->assertViewHas('totals', fn ($t) => $t->entries == 1 && $t->remaining == 41 && $t->people == 1);

        $this->actingAs($admin);
        $this->get(route('debtor-history', $own->id))->assertNotFound();
        Livewire::test(Debtors::class)->assertViewHas('debtors', fn ($rows) => $rows->pluck('id')->all() === [$foreign->id]);
    }

    public function test_phones_are_unique_within_a_book_but_reusable_in_another_book(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->actingAs($first);
        Livewire::test(Debtors::class)->set('name', 'First')->set('phone', 1234567)->call('create')->assertHasNoErrors();
        Livewire::test(Debtors::class)->set('name', 'Duplicate')->set('phone', 1234567)->call('create')->assertHasErrors(['phone' => 'unique']);
        $this->actingAs($second);
        Livewire::test(Debtors::class)->set('name', 'Second')->set('phone', 1234567)->call('create')->assertHasNoErrors();

        $this->assertDatabaseHas('debtors', ['user_id' => $first->id, 'phone' => 1234567]);
        $this->assertDatabaseHas('debtors', ['user_id' => $second->id, 'phone' => 1234567]);
        $this->assertDatabaseCount('debtors', 2);
    }

    public function test_foreign_debtor_cannot_be_used_for_credit_or_repayment(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $foreign = Debtor::factory()->for($owner)->create(['phone' => 1234567]);
        $this->actingAs($other);

        foreach (['credit', 'debit'] as $direction) {
            Livewire::test(TransactionHistory::class)->call('start', $direction)
                ->set('debtorId', $foreign->id)->set('amount', '50')->call('save')->assertStatus(404);
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_foreign_records_cannot_be_edited_or_removed_by_direct_actions_or_bulk_selection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $foreign = Debtor::factory()->for($owner)->create(['phone' => 1234567]);
        $own = Debtor::factory()->for($other)->create(['phone' => 7654321]);
        $foreignTransaction = Transaction::factory()->create([
            'user_id' => $owner->id, 'debtor_id' => $foreign->id, 'transaction_type' => 'credit',
            'pay_amount' => '50.00', 'transaction_remark' => 'keep private',
        ]);
        $this->actingAs($other);

        try {
            Livewire::test(Debtors::class)->call('edit', $foreign->id);
            $this->fail('Foreign debtor was editable.');
        } catch (ModelNotFoundException) {
        }
        try {
            Livewire::test(TransactionHistory::class)->call('edit', $foreignTransaction->id);
            $this->fail('Foreign transaction was editable.');
        } catch (ModelNotFoundException) {
        }
        Livewire::test(Debtors::class)->set('selectedRows', [$foreign->id, $own->id])->call('deleteSelectedRows')->assertHasErrors('delete');
        $this->assertDatabaseHas('debtors', ['id' => $foreign->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('transactions', ['id' => $foreignTransaction->id]);
        $this->assertDatabaseHas('debtors', ['id' => $own->id]);
    }

    public function test_administrator_cannot_delete_a_user_with_a_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        Debtor::factory()->for($owner)->create();
        $this->actingAs($admin);

        Livewire::test(Users::class)->set('selectedRows', [$owner->id])->call('deleteSelectedRows')->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_amount_search_in_one_debtor_history_cannot_match_another_book(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $own = Debtor::factory()->for($owner)->create(['phone' => 1234567]);
        $foreign = Debtor::factory()->for($other)->create(['phone' => 7654321]);
        Transaction::factory()->create([
            'user_id' => $other->id, 'debtor_id' => $foreign->id, 'transaction_type' => 'debit',
            'received_amount' => '777.00', 'transaction_remark' => 'Hidden Foreign Payment',
        ]);
        $this->actingAs($owner);

        Livewire::test(DebtorHistory::class, ['id' => $own->id])
            ->set('search', '777')
            ->assertDontSee('Hidden Foreign Payment')
            ->assertViewHas('transactions', fn ($rows) => $rows->isEmpty());
    }
}
