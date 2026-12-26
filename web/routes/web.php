<?php

use App\Http\Controllers\GateController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PublicEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::post('/events/{slug}/orders', [OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('orders.store');
Route::get('/orders/{order_code}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/gate/{event}', [GateController::class, 'show'])->name('gate.scanner');

if (app()->environment(['local', 'testing'])) {
    Route::post('/orders/{order_code}/simulate-pay', [OrderController::class, 'simulatePay'])
        ->name('orders.simulate-pay');
}
