<?php

use DickDoodle\Matomo\Http\Controllers\CartTrackingController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

Route::middleware(['web', 'shop', NoCacheMiddleware::class])
    ->get('matomo/cart', CartTrackingController::class)
    ->name('matomo.cart');
