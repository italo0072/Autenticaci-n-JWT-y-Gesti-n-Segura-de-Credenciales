<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('register', 'register')->middleware('throttle:registration');
    Route::post('login', 'login')->middleware('throttle:login');

    Route::middleware('auth:api')->group(function (): void {
        Route::get('me', 'me');
        Route::post('logout', 'logout');
    });
});

Route::middleware('auth:api')->group(function (): void {
    Route::apiResource('books', BookController::class);
    Route::apiResource('loans', LoanController::class)->only(['index', 'store', 'show']);
    Route::patch('loans/{loan}/return', [LoanController::class, 'returnBook'])->name('loans.return');
});
