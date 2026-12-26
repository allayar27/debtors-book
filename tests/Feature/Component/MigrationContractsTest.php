<?php

namespace Tests\Feature\Component;

use App\Http\Livewire\Debtors;
use App\Http\Livewire\TransactionHistory;
use App\Http\Livewire\Notifications;
use App\Http\Livewire\UserProfile;
use App\Models\Debtor;
use App\Models\User;
use App\Notifications\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MigrationContractsTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_directions_open_the_same_operation_form(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(TransactionHistory::class)
            ->call('start', 'credit')->assertSee('Сумма, UZS')->assertSet('direction', 'credit')
            ->call('start', 'debit')->assertSee('Сумма, UZS')->assertSet('direction', 'debit');
    }

    public function test_profile_name_event_has_the_named_payload_used_by_javascript(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(UserProfile::class)->set('name', 'Updated Demo')
            ->call('updateProfile')->assertHasNoErrors()
            ->assertDispatched('nameChanged', name: 'Updated Demo')
            ->assertDispatched('profileUpdated');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated Demo']);
    }

    public function test_livewire_upload_keeps_the_avatar_disk_and_public_url(): void
    {
        Storage::fake('avatars');
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(UserProfile::class)
            ->set('image', UploadedFile::fake()->image('avatar.png', 16, 16))
            ->assertHasNoErrors()->assertDispatched('avatar updated');

        $avatar = $user->fresh()->avatar;
        $this->assertNotEmpty($avatar);
        Storage::disk('avatars')->assertExists($avatar);
        $this->assertSame(asset('storage/avatars/'.$avatar), $user->fresh()->avatar_url);
    }

    public function test_bootstrap_pagination_and_bulk_selection_use_the_current_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $ids = [];
        for ($index = 0; $index < 6; $index++) {
            $ids[] = Debtor::factory()->for($user)->create(['phone' => 20000 + $index])->id;
        }

        Livewire::test(Debtors::class)->set('perPage', 2)
            ->assertViewHas('debtors', fn ($rows) => $rows->total() === 6 && $rows->count() === 2)
            ->call('gotoPage', 2)
            ->assertViewHas('debtors', fn ($rows) => $rows->pluck('id')->all() === [$ids[2], $ids[3]])
            ->set('selectPageRows', true)
            ->assertSet('selectedRows', fn ($selected) => collect($selected)->values()->all() === [(string) $ids[2], (string) $ids[3]]);
    }

    public function test_database_notification_bulk_actions_keep_their_events(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->notify(new UserNotification($user));
        $notification = $user->notifications()->latest()->first();

        Livewire::test(Notifications::class)->set('selectedRows', [$notification->id])
            ->call('MarkAsReadSelectedRows')->assertDispatched('MarkedAsRead');
        $this->assertNotNull($notification->fresh()->read_at);

        Livewire::test(Notifications::class)->set('selectedRows', [$notification->id])
            ->call('deleteSelectedRows')->assertDispatched('deleted');
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }
}
