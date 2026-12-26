<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Livewire\DebtorHistory;
use App\Http\Livewire\DebtorReport;
use App\Http\Livewire\Debtors;
use App\Http\Livewire\Home;
use App\Http\Livewire\Notifications;
use App\Http\Livewire\TransactionHistory;
use App\Http\Livewire\UserProfile;
use App\Http\Livewire\Users;
use Illuminate\Support\Facades\Route;


Route::middleware('guest')->group(function () {

    Route::get('/', [AuthController::class, 'index'])->name('/');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot', [AuthController::class, 'showForgotForm'])->name('forgot');
    Route::post('/forgot_process', [AuthController::class, 'forgot'])->name('forgot_process');

});

Route::middleware('auth')->prefix('home')->group(function () {

    Route::get('/', Home::class)->name('dashboard');
    Route::get('/transactions_history', TransactionHistory::class)->name('transaction-history');
    Route::get('debtor_history/{id}', DebtorHistory::class)->name('debtor-history');
    Route::get('/debtor_report', DebtorReport::class)->name('debtor-report');
    Route::get('/debtors', Debtors::class)->name('debtors');
    Route::get('/users', Users::class)->name('users');
    Route::get('/debts', fn () => redirect()->route('transaction-history', ['type' => 'credit']))->name('debts');
    Route::get('/paid_debts', fn () => redirect()->route('transaction-history', ['type' => 'debit']))->name('paid-debts');
    Route::get('/notifications', Notifications::class)->name('notifications');
    Route::get('/user/profile', UserProfile::class)->name('user.profile');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});


