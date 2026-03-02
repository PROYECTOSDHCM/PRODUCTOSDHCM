<?php

use App\Http\Controllers\Api\TradeController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.key')->group(function () {
    Route::get('/trades',  [TradeController::class, 'index']);
    Route::post('/trades', [TradeController::class, 'store']);
});
