<?php

use App\Http\Controllers\AlertChannelController;
use App\Http\Controllers\MonitorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/dashboard', '/monitors')->name('dashboard');

    Route::resource('monitors', MonitorController::class)
        ->except('show')
        ->middlewareFor(['edit', 'update'], 'can:update,monitor')
        ->middlewareFor('destroy', 'can:delete,monitor');

    Route::resource('alert-channels', AlertChannelController::class)
        ->only('index', 'store', 'destroy')
        ->middlewareFor('store', 'throttle:10,1')
        ->middlewareFor('destroy', 'can:delete,alert_channel');
});
