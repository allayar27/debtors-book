<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LocalDevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            throw new RuntimeException('LocalDevelopmentSeeder is available only in the local environment.');
        }

        $user = User::firstOrCreate(['email' => 'demo@debtors-book.test'], [
            'name' => 'Demo',
            'password' => Hash::make('local-password'),
            'role' => 'admin',
        ]);

        if ($user->role !== 'admin') {
            $user->update(['role' => 'admin']);
        }

        Log::info('Local development user ready', ['user_id' => $user->id, 'created' => $user->wasRecentlyCreated]);
    }
}
