<?php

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
});
