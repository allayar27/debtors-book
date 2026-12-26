<?php

namespace Tests\Feature\Component;

use App\Actions\SaveDebtOperation;
use App\Http\Livewire\DebtorHistory;
use App\Http\Livewire\DebtorReport;
use App\Http\Livewire\Debtors;
use App\Http\Livewire\Home;
use App\Http\Livewire\TransactionHistory;
use App\Models\Debtor;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BalanceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Debtor $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->actingAs($this->owner);
        $this->card = Debtor::factory()->for($this->owner)->create();
    }

    private function record(string $type, string $amount, ?Debtor $card = null): Transaction
    {
        $action = new SaveDebtOperation($this->owner->id, ($card ?? $this->card)->id, $type, $amount, '');
        return $action->save((string) Str::uuid(), $action->preview()['cards']);
    }

    private function remaining(?Debtor $card = null): string
    {
        return Debtor::ledger($this->owner->id)->findOrFail(($card ?? $this->card)->id)->remaining;
    }

    public function test_one_card_tracks_partial_full_and_new_debt(): void
    {
        $history = Livewire::test(DebtorHistory::class, ['id' => $this->card->id]);
        $history->assertSee('Без операций');
        foreach ([['credit', '100000', '100000.00'], ['debit', '30000', '70000.00'], ['credit', '20000', '90000.00']] as [$type, $amount, $balance]) {
            $history->call('start', $type)->set('amount', $amount)->assertSee($balance)
                ->call('save')->assertHasNoErrors();
            $this->assertSame($balance, $this->remaining());
        }
        $history->call('start', 'debit')->call('returnAll')->assertSet('amount', '90000.00')
            ->call('save')->assertHasNoErrors()->assertSee('Погашено');
        Livewire::test(Home::class)->assertViewHas('totals', fn ($t) => $t->active == 0 && $t->remaining == 0 && $t->issued == 120000 && $t->returned == 120000);
        Livewire::test(Debtors::class)->set('status', 'active')->assertViewHas('debtors', fn ($r) => $r->isEmpty())
            ->set('status', 'closed')->assertViewHas('debtors', fn ($r) => $r->count() === 1);
        $history->call('start', 'credit')->set('amount', '15000')->call('save')->assertHasNoErrors();
        $this->assertSame('15000.00', $this->remaining());
        $this->assertDatabaseCount('transactions', 5);
    }

    public function test_overpayment_and_invalid_amounts_cannot_be_saved(): void
    {
        $form = Livewire::test(TransactionHistory::class)->call('start', 'debit')->set('debtorId', $this->card->id);
        $form->set('amount', '1234')->call('save')->assertHasErrors('amount');
        $this->record('credit', '50.00');
        $form->set('amount', '50,01')->call('save')->assertHasErrors('amount')->assertSee('Можно вернуть не больше 50.00');
        foreach (['0', '-1', '1.234', '1e2', '1,00.00', '100000000', ''] as $amount) {
            $form->set('amount', $amount)->call('save')->assertHasErrors('amount');
        }
        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame('50.00', $this->remaining());
    }

    public function test_decimal_payments_and_large_totals_are_exact(): void
    {
        $this->record('credit', '100.00');
        Livewire::test(TransactionHistory::class)->call('start', 'debit')->set('debtorId', $this->card->id)
            ->set('amount', '23,45')->call('save')->assertHasNoErrors();
        $this->assertSame('76.55', $this->remaining());
        $this->record('credit', '99999999.99');
        $this->assertSame('100000076.54', $this->remaining());
    }

    public function test_edit_move_and_cancellation_check_intermediate_balances(): void
    {
        $other = Debtor::factory()->for($this->owner)->create();
        $first = $this->record('credit', '100.00');
        $repayment = $this->record('debit', '80.00');
        $this->record('credit', '50.00');
        $form = Livewire::test(TransactionHistory::class);
        $form->call('edit', $first->id)->set('amount', '60')->call('save')->assertHasErrors('amount');
        $form->call('edit', $first->id)->set('debtorId', $other->id)->call('save')->assertHasErrors('amount');
        $form->call('edit', $first->id, true)->call('save')->assertHasErrors('amount');
        $form->call('edit', $repayment->id)->set('debtorId', $other->id)->call('save')->assertHasErrors('amount');
        $this->assertSame('70.00', $this->remaining());
        $this->assertSame('0.00', $this->remaining($other));
        $form->call('edit', $repayment->id)->set('amount', '40')->call('save')->assertHasNoErrors();
        $this->assertSame('110.00', $this->remaining());
        $form->call('edit', $repayment->id, true)->call('save')->assertHasNoErrors()->assertSee('Отменено');
        $this->assertSame('150.00', $this->remaining());
        $this->assertNotNull($repayment->fresh()->cancelled_at);
        $form->call('edit', $first->id)->set('debtorId', $other->id)->call('save')->assertHasNoErrors();
        $this->assertSame('50.00', $this->remaining());
        $this->assertSame('100.00', $this->remaining($other));
    }

    public function test_duplicate_submission_and_stale_preview(): void
    {
        $key = (string) Str::uuid();
        $action = new SaveDebtOperation($this->owner->id, $this->card->id, 'credit', '100.00', '');
        $preview = $action->preview()['cards'];
        $first = $action->save($key, $preview);
        $this->assertSame($first->id, $action->save($key, $preview)->id);
        $this->assertDatabaseCount('transactions', 1);
        $pending = new SaveDebtOperation($this->owner->id, $this->card->id, 'debit', '80.00', '');
        $expected = $pending->preview()['cards'];
        $this->record('debit', '80.00');
        try {
            $pending->save((string) Str::uuid(), $expected);
            $this->fail('Stale payment accepted');
        } catch (ValidationException) {
            $this->assertSame('20.00', $this->remaining());
        }
    }

    public function test_report_and_filtered_history_use_previous_period_balance(): void
    {
        $this->travelTo(now()->setDate(2026, 5, 31)->endOfDay());
        $this->record('credit', '100000.00');
        $this->travelTo(now()->setDate(2026, 6, 30)->endOfDay());
        $this->record('debit', '30000.00');
        $this->travelTo(now()->setDate(2026, 7, 1)->startOfDay());
        $this->record('debit', '70000.00');
        Livewire::test(DebtorReport::class)->set('from', '2026-06-01')->set('to', '2026-06-30')
            ->assertViewHas('totals', fn ($t) => $t->opening == 100000 && $t->issued == 0 && $t->returned == 30000 && $t->remaining == 70000)
            ->set('to', '2026-05-01')->assertSee('Проверьте даты');
        Livewire::test(TransactionHistory::class)->set('type', 'debit')->set('to', '2026-06-30')
            ->assertViewHas('transactions', fn ($rows) => $rows->count() === 1 && $rows->first()->remaining == 70000);
        $this->assertSame('0.00', $this->remaining());
    }

    public function test_pagination_keeps_running_balance_and_same_second_order(): void
    {
        $this->freezeSecond();
        for ($i = 1; $i <= 12; $i++) {
            $this->record('credit', '10.00');
        }
        Livewire::test(TransactionHistory::class)
            ->assertViewHas('transactions', fn ($rows) => $rows->first()->remaining === '120.00')
            ->call('gotoPage', 2)
            ->assertViewHas('transactions', fn ($rows) => $rows->first()->remaining === '20.00');
    }

    public function test_stale_edit_cannot_replace_newer_revision(): void
    {
        $row = $this->record('credit', '100.00');
        $form = Livewire::test(TransactionHistory::class)->call('edit', $row->id)->set('amount', '60');
        Livewire::test(TransactionHistory::class)->call('edit', $row->id)->set('amount', '70')->call('save')->assertHasNoErrors();
        $form->call('save')->assertHasErrors('amount');
        $this->assertSame('70.00', $this->remaining());
    }

    public function test_reusing_a_request_key_with_different_data_is_rejected(): void
    {
        $key = (string) Str::uuid();
        $first = new SaveDebtOperation($this->owner->id, $this->card->id, 'credit', '100.00', '');
        $first->save($key, $first->preview()['cards']);
        $different = new SaveDebtOperation($this->owner->id, $this->card->id, 'credit', '50.00', '');
        try {
            $different->save($key, $different->preview()['cards']);
            $this->fail('Duplicate key accepted');
        } catch (ValidationException) {
            $this->assertSame('100.00', $this->remaining());
        }
    }
}
