<?php

use App\Livewire\MiniBudget\Categories;
use App\Livewire\MiniBudget\DataOwnership;
use App\Livewire\MiniBudget\Dashboard;
use App\Livewire\MiniBudget\Debts;
use App\Livewire\MiniBudget\Expenses;
use App\Livewire\MiniBudget\ExtraIncome;
use App\Livewire\MiniBudget\Goals;
use App\Livewire\MiniBudget\More;
use App\Livewire\MiniBudget\NetWorth;
use App\Livewire\MiniBudget\RecoveryProgress;
use App\Livewire\MiniBudget\WeeklyReview;
use App\Livewire\MiniBudget\Unlock;
use App\Http\Middleware\EnsureAppIsUnlocked;
use Illuminate\Support\Facades\Route;

Route::livewire('unlock', Unlock::class)->name('app-lock.unlock');

Route::middleware(EnsureAppIsUnlocked::class)->group(function (): void {
    Route::redirect('/', '/dashboard')->name('home');

    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('expenses', Expenses::class)->name('expenses.index');
    Route::livewire('categories', Categories::class)->name('categories.index');
    Route::livewire('debts', Debts::class)->name('debts.index');
    Route::livewire('more', More::class)->name('more.index');
    Route::livewire('weekly-review', WeeklyReview::class)->name('weekly-review.index');
    Route::livewire('net-worth', NetWorth::class)->name('net-worth.index');
    Route::livewire('extra-income', ExtraIncome::class)->name('extra-income.index');
    Route::livewire('goals', Goals::class)->name('goals.index');
    Route::livewire('recovery-progress', RecoveryProgress::class)->name('recovery-progress.index');
    Route::livewire('data-ownership', DataOwnership::class)->name('data-ownership.index');

    require __DIR__.'/settings.php';
});
