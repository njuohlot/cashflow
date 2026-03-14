<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Webhooks\ProjectedPaymentsWebhookController;

Route::post('/webhooks/projected-payments/{location:location_id}', [ProjectedPaymentsWebhookController::class, 'handle'])
    ->name('webhooks.projected-payments')
    ->middleware(['signed:relative', 'webhook.secret', 'throttle:120,1']);
