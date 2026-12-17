<?php

use App\Http\Controllers\AlertChannelController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\StatusPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public, and without the "web" group: visitors need no session or cookies.
Route::get('/status/{slug}', PublicStatusPageController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('status-pages.public');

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

    Route::resource('status-pages', StatusPageController::class)
        ->except('show')
        ->middlewareFor(['edit', 'update'], 'can:update,status_page')
        ->middlewareFor('destroy', 'can:delete,status_page');
});
