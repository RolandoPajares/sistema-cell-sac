<?php

use App\Http\Controllers\Api\MercadoPagoWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/mercado-pago', MercadoPagoWebhookController::class)->name('api.mercado-pago.webhook');
