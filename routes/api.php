<?php

use App\Http\Controllers\Api\WifiAuthorizeController;
use Illuminate\Support\Facades\Route;

Route::post('/wifi/authorize', WifiAuthorizeController::class)
    ->middleware('throttle:wifi-authorize');
