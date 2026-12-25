<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaizeAIController;

Route::prefix('maize')->middleware('throttle:10,1')->group(function () {
    Route::post('/ask', [MaizeAIController::class, 'ask']);
    Route::get('/history/{uuid}', [MaizeAIController::class, 'history']);
});
