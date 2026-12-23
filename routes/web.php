<?php

use App\Http\Controllers\AlertChannelConfirmationController;
use App\Http\Controllers\AlertChannelController;
use App\Http\Controllers\MaintenanceWindowController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\StatusPageController;
use App\Http\Controllers\TeamInvitationAcceptanceController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TeamMemberController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/monitors');

// Public, and without the "web" group: visitors need no session or cookies.
Route::get('/status/{slug}', PublicStatusPageController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:60,1')
    ->name('status-pages.public');

// For the owner of an alert address, who may not have an account.
Route::middleware(['signed', 'throttle:20,1'])->controller(AlertChannelConfirmationController::class)->group(function () {
    Route::get('/alert-channels/{alertChannel}/confirmation', 'show')->name('alert-channels.confirmation');
    Route::post('/alert-channels/{alertChannel}/confirmation', 'store');
});

// For an invited person, who has no account yet.
Route::middleware(['signed', 'throttle:20,1'])->controller(TeamInvitationAcceptanceController::class)->group(function () {
    Route::get('/team-invitations/{teamInvitation}/acceptance', 'show')->name('team-invitations.acceptance');
    Route::post('/team-invitations/{teamInvitation}/acceptance', 'store')->middleware('guest');
});

// Not behind "verified": after mistyping a new email address, users must be able to fix it.
Route::view('/account', 'account.edit')->middleware('auth')->name('account.edit');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('/dashboard', '/monitors')->name('dashboard');

    Route::resource('monitors', MonitorController::class)
        ->middlewareFor('show', 'can:view,monitor')
        ->middlewareFor(['edit', 'update'], 'can:update,monitor')
        ->middlewareFor('destroy', 'can:delete,monitor');

    // Scoped, so a window of another monitor cannot be reached through this one.
    Route::resource('monitors.maintenance-windows', MaintenanceWindowController::class)
        ->only('store', 'destroy')
        ->scoped()
        ->middleware('can:update,monitor');

    Route::resource('alert-channels', AlertChannelController::class)
        ->only('index', 'store', 'destroy')
        ->middlewareFor('store', 'throttle:10,1')
        ->middlewareFor('destroy', 'can:delete,alert_channel');

    Route::resource('status-pages', StatusPageController::class)
        ->except('show')
        ->middlewareFor(['edit', 'update'], 'can:update,status_page')
        ->middlewareFor('destroy', 'can:delete,status_page');

    Route::resource('team-members', TeamMemberController::class)
        ->only('index', 'destroy')
        ->parameters(['team-members' => 'membership'])
        ->middlewareFor('destroy', 'can:delete,membership');

    Route::resource('team-invitations', TeamInvitationController::class)
        ->only('store', 'destroy')
        ->middlewareFor('store', 'throttle:10,1')
        ->middlewareFor('destroy', 'can:delete,team_invitation');
});
