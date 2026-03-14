<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LocationDeployController;
use App\Http\Controllers\CashflowAppController;
use App\Http\Controllers\GhlOAuthController;
use App\Http\Controllers\PublicDashboardController;

Route::get('/', function () {
    return view('auth.login');
});

/**
 * PUBLIC DASHBOARD (Signed link)
 * NOTE:
 * - We use `signed.except` so your JS can append query params (contactId, oppId, etc)
 * - Bind Location by ID (default) OR by location_id if you prefer. I’m using ID here since your URL is /public/dashboard/{location}
 */
Route::middleware(['signed.except', 'throttle:120,1'])->group(function () {
    Route::get('/public/dashboard/{location:location_id}', [PublicDashboardController::class, 'show'])
        ->name('public.dashboard');

    Route::get('/public/dashboard/{location:location_id}/invoices', [PublicDashboardController::class, 'invoices'])
        ->name('public.dashboard.invoices');

    Route::get('/public/dashboard/{location:location_id}/export', [PublicDashboardController::class, 'exportForecast'])
        ->name('public.dashboard.export');
});

/**
 * This is the URL you put inside GHL Custom Menu Links.
 * MUST be signed. Keep this strict signed (no extra params needed).
 */
Route::get('/app/cashflow/{location:location_id}', [CashflowAppController::class, 'show'])
    ->middleware('signed.except')
    ->name('app.cashflow');

Route::get('/dashboard', [DashboardController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/integrations/ghl/connect', [GhlOAuthController::class, 'connect'])->name('ghl.connect');
   
    // choose ONE callback name; keep oauth.callback to match your controller redirect usage
    Route::get('/oauth/callback', [GhlOAuthController::class, 'callback'])->name('oauth.callback');

    Route::post('/integrations/ghl/disconnect', [GhlOAuthController::class, 'disconnect'])->name('ghl.disconnect');

    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::post('/locations/active', [LocationController::class, 'setActive'])->name('locations.setActive');
    Route::post('/locations/{location}/toggle', [LocationController::class, 'toggle'])->name('locations.toggle');
    Route::post('/locations/{location}/mark-deployed', [LocationController::class, 'markDeployed'])
        ->name('locations.markDeployed');

    Route::get('/locations/{location}/deploy', [LocationDeployController::class, 'show'])
        ->name('locations.deploy');

    Route::post('/locations/{location}/webhook-secret/rotate', [LocationController::class, 'rotateWebhookSecret'])
        ->name('locations.webhook.rotate');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
