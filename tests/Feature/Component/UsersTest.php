<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\Users;
use App\Models\Debtor;
use App\Models\User;
use App\Notifications\debtor\DebtorNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;


    public function test_create_users()
    {
        $user = User::factory()->create(['id' => 1, 'role' => 'admin']);

        $this->actingAs($user)->get(route('users'))->assertOk();

        Livewire::test(Users::class)
            ->set('name', 'User')
            ->set('email', 'test@mail.com')
            ->set('password', 'pass1234')
            ->set('password_confirmation', 'pass1234')
            ->call('create');

        $this->assertTrue(User::where('name', 'User')->exists());
        $this->assertSame('user', User::where('email', 'test@mail.com')->firstOrFail()->role);

    }


    public function test_users_fields_is_required()
    {
        $user = User::factory()->create(['id' => 1, 'role' => 'admin']);

        $this->actingAs($user)->get(route('users'))->assertOk();

        Livewire::test(Users::class)
            ->set('name', '')
            ->set('email', '')
            ->call('create')
            ->assertHasErrors([
                'name' => 'required',
                'email' => 'required'
            ]);
    }


    public function test_delete_users()
    {
        $user = User::factory()->create(['id' => 1, 'role' => 'admin']);
        $this->actingAs($user)->get(route('users'))->assertOk();

        $create = User::factory()->create([
            'id' => 2,
            'name' => 'Debtor',
            'email' => 'test@mail.com'
        ]);

        Livewire::test(Users::class)
            ->call('deleteConfirm', $create->id)
            ->assertDispatched('delete-confirm')
            ->call('delete');

        $this->assertDatabaseMissing('users', ['id' => 2]);
    }


    public function test_component_can_render()
    {
        $this->actingAs(User::factory()->create(['id' => 1, 'role' => 'admin']));
        $component = Livewire::test(Users::class);
        $component->assertStatus(200);
    }

    public function test_regular_user_cannot_open_users_page_or_see_its_navigation_link()
    {
        User::factory()->create(['id' => 1, 'role' => 'admin']);
        $regular = User::factory()->create();

        $this->actingAs($regular)->get(route('users'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('users').'"', false);
    }

    public function test_regular_user_cannot_create_users_through_livewire_update()
    {
        $admin = User::factory()->create(['id' => 1, 'role' => 'admin']);
        $regular = User::factory()->create();
        $this->actingAs($admin);
        $component = Livewire::test(Users::class)
            ->set('name', 'Unauthorized')
            ->set('email', 'unauthorized@example.test')
            ->set('password', 'pass1234')
            ->set('password_confirmation', 'pass1234');

        $this->actingAs($regular);
        $component->call('create')->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
    }

    public function test_administrator_cannot_delete_own_account()
    {
        $admin = User::factory()->create(['id' => 1, 'role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(Users::class)->call('deleteConfirm', $admin->id)
            ->call('delete')->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_bulk_delete_cannot_include_administrator()
    {
        $admin = User::factory()->create(['id' => 1, 'role' => 'admin']);
        $regular = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(Users::class)->set('selectedRows', [$admin->id, $regular->id])
            ->call('deleteSelectedRows')->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $regular->id]);
    }

    public function test_admin_role_grants_access_independently_of_user_id()
    {
        $first = User::factory()->create(['id' => 1, 'role' => 'user']);
        $admin = User::factory()->create(['id' => 2, 'role' => 'admin']);

        $this->actingAs($first)->get(route('users'))->assertForbidden();
        $this->actingAs($admin)->get(route('users'))->assertOk();

        Livewire::test(Users::class)->call('edit', $first->id)
            ->set('role', 'admin')->call('update')->assertHasNoErrors();
        $this->assertSame('admin', $first->fresh()->role);
    }

    public function test_last_administrator_cannot_be_demoted()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(Users::class)->call('edit', $admin->id)
            ->set('role', 'user')->call('update')->assertHasErrors(['role']);

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_create_another_admin_but_invalid_role_is_rejected()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(Users::class)->set('name', 'Коллега')
            ->set('email', 'colleague@example.test')->set('password', 'pass1234')
            ->set('password_confirmation', 'pass1234')->set('role', 'admin')
            ->call('create')->assertHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'colleague@example.test', 'role' => 'admin']);

        Livewire::test(Users::class)->set('name', 'Неверная роль')
            ->set('email', 'invalid@example.test')->set('password', 'pass1234')
            ->set('password_confirmation', 'pass1234')->set('role', 'owner')
            ->call('create')->assertHasErrors(['role' => 'in']);
        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.test']);
    }

    public function test_admin_can_demote_another_admin_and_bulk_selection_skips_admins()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $regular = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(Users::class)->set('selectPageRows', true)
            ->assertSet('selectedRows', fn ($ids) => $ids->values()->all() === [(string) $regular->id])
            ->call('edit', $otherAdmin->id)->set('role', 'user')
            ->call('update')->assertHasNoErrors();

        $this->assertSame('user', $otherAdmin->fresh()->role);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_debtor_notifications_go_only_to_book_owner()
    {
        Notification::fake();
        $first = User::factory()->create(['id' => 1, 'role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        Debtor::factory()->for($first)->create();

        Notification::assertSentTo($first, DebtorNotification::class);
        Notification::assertNotSentTo($admin, DebtorNotification::class);
    }
}
