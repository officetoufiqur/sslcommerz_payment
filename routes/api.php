<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiPaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/payment/initiate', [ApiPaymentController::class, 'initiate']);
Route::post('/payment/success', [ApiPaymentController::class, 'success'])->name('payment.success');
Route::post('/payment/fail', [ApiPaymentController::class, 'fail'])->name('payment.fail');
Route::post('/payment/cancel', [ApiPaymentController::class, 'cancel'])->name('payment.cancel');
Route::post('/payment/ipn', [ApiPaymentController::class, 'ipn'])->name('payment.ipn');