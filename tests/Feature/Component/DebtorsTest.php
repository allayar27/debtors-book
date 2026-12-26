<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\Debtors;
use App\Models\Debtor;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DebtorsTest extends TestCase
{
    use RefreshDatabase;


    public function test_auth_user_can_create_debtors()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/home/debtors')->assertOk();

        Livewire::test(Debtors::class)
                ->set('name', 'Bob')
                ->set('phone', 123456789)
                ->call('create');

        $this->assertTrue(Debtor::where('name', 'Bob')->exists());
        
    }


    public function test_debtors_fields_is_required()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/home/debtors')->assertOk();

        Livewire::test(Debtors::class)
            ->set('name', '')
            ->set('phone', )
            ->call('create')
            ->assertHasErrors([
                'name' => 'required',
                'phone' => 'required'
            ]);
    }


    public function test_auth_user_can_delete_debtors()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/home/debtors')->assertOk();

        $debtor = Debtor::factory()->for($user)->create([
            'id' => 1,
            'name' => 'Debtor',
            'phone' => 123456789
        ]);

        Livewire::test(Debtors::class)
                ->call('deleteConfirm', $debtor->id)
                ->assertDispatched('delete-confirm')
                ->call('delete');

        $this->assertDatabaseMissing('debtors', ['id' => 1]);
    }


    public function test_the_debtors_component_can_render()
    {
        $component = $this->actingAs(User::factory()->create());
        Livewire::test(Debtors::class)->assertStatus(200);
    }

    public function test_bulk_delete_rejects_the_entire_selection_when_one_card_has_history()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $selected = Debtor::factory()->for($user)->create();
        $kept = Debtor::factory()->for($user)->create();
        $selectedTransaction = Transaction::factory()->create(['user_id' => $user->id, 'debtor_id' => $selected->id, 'transaction_type' => 'credit', 'pay_amount' => 100, 'transaction_remark' => 'selected']);

        Livewire::test(Debtors::class)->set('selectedRows', [$selected->id, $kept->id])
            ->call('deleteSelectedRows')->assertHasErrors('delete');

        $this->assertDatabaseHas('debtors', ['id' => $selected->id]);
        $this->assertDatabaseHas('transactions', ['id' => $selectedTransaction->id]);
        $this->assertDatabaseHas('debtors', ['id' => $kept->id]);
        Livewire::test(Debtors::class)->set('selectedRows', [$kept->id])->call('deleteSelectedRows')->assertDispatched('deleted');
        $this->assertDatabaseMissing('debtors', ['id' => $kept->id]);
    }

}
