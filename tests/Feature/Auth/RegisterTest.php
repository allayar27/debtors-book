<?php

namespace Tests\Feature\Auth;

use App\Http\Livewire\Debtors;
use App\Http\Livewire\DebtorHistory;
use App\Models\Debtor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_registration_page(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSee('Регистрация')
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('admin/dist/css/auth.css');
    }

    public function test_first_registered_user_is_regular_even_if_role_is_submitted(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Новый пользователь',
            'email' => 'new@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('secure-pass-123', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('users'))->assertForbidden();
    }

    public function test_registration_requires_confirmation_and_unique_email(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->post(route('register.store'), [
            'name' => 'Другой',
            'email' => 'taken@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'different-pass',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registered_user_starts_with_an_empty_private_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Debtor::factory()->for($admin)->create(['name' => 'Private Admin Debt', 'phone' => 1234567]);

        $this->post(route('register.store'), [
            'name' => 'Владелец',
            'email' => 'owner@example.test',
            'password' => 'secure-pass-123',
            'password_confirmation' => 'secure-pass-123',
        ])->assertRedirect(route('dashboard'));

        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->get(route('debtors'))->assertOk()->assertDontSee('Private Admin Debt');
        Livewire::test(Debtors::class)->assertViewHas('debtors', fn ($rows) => $rows->total() === 0)
            ->set('name', 'Мой должник')->set('phone', 1234567)->call('create')->assertHasNoErrors();
        $this->assertDatabaseHas('debtors', ['name' => 'Мой должник', 'user_id' => $owner->id]);
        $card = $owner->debtors()->firstOrFail();
        $this->get(route('debtor-history', $card->id))->assertOk()->assertSee('Без операций');
        Livewire::test(DebtorHistory::class, ['id' => $card->id])
            ->call('start', 'credit')->set('amount', '100')->call('save')->assertHasNoErrors()
            ->call('start', 'debit')->call('returnAll')->call('save')->assertHasNoErrors()
            ->assertSee('Погашено');
        $this->get(route('dashboard'))->assertSee('Мне должны')->assertSee('0.00 UZS');
    }

    public function test_signed_in_user_cannot_open_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))->assertRedirect(route('dashboard'));
    }
}
