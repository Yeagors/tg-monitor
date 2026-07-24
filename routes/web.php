<?php

declare(strict_types=1);

use App\Http\Controllers\BillingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TelegramBotController;
use App\Livewire\Billing;
use App\Livewire\Filters;
use App\Livewire\Matches;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Кабинет
    Route::get('/filters', Filters::class)->name('filters');
    Route::get('/matches', Matches::class)->name('matches');

    // Тарифы и оплата
    Route::get('/billing', Billing::class)->name('billing');
    Route::get('/billing/{payment}', [BillingController::class, 'show'])->name('billing.show');
    Route::get('/billing/{payment}/status', [BillingController::class, 'status'])->name('billing.status');
    Route::get('/billing/{payment}/confirm-fake', [BillingController::class, 'confirmFake'])->name('billing.fake.confirm');

    // Привязка Telegram: генерируем токен и уводим в бота по deep-link
    Route::get('/telegram/connect', function () {
        $token = Str::random(24);
        Cache::put('tg_link:'.$token, auth()->id(), now()->addHour());

        $botUsername = (string) config('services.telegram.bot_username', '');
        if ($botUsername === '') {
            return back()->with('status', 'Не задан TELEGRAM_BOT_USERNAME — обратитесь к администратору.');
        }

        return redirect()->away('https://t.me/'.$botUsername.'?start='.$token);
    })->name('telegram.connect');
});

// Вебхуки (без auth/CSRF — см. bootstrap/app.php)
Route::post('/billing/webhook/tbank', [BillingController::class, 'webhookTBank'])->name('billing.webhook.tbank');
Route::post('/telegram/webhook', [TelegramBotController::class, 'webhook'])->name('telegram.webhook');

require __DIR__.'/auth.php';
