<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\RestaurantTableController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::controller(AuthController::class)->group(function() {
    Route::post('/register','register');
    Route::post('/login','login');
});

Route::middleware('auth:sanctum')->group(function (){
    Route::apiResource('categories',CategoryController::class);
    Route::apiResource('products',ProductController::class);
    Route::apiResource('restaurant-tables',RestaurantTableController::class);
    Route::apiResource('orders',OrderController::class);

    Route::post(
        '/payments/online',
        [PaymentController::class,'createOnlinePayment'
        ]
    );

    Route::patch('/orders/{order}/status',[OrderController::class,'updateStatus']);


    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::post('/payments/{payment}/refund',[PaymentController::class,'refund'])->whereNumber('payment');

    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->whereNumber('payment');
    Route::get('/orders/{id}/payments',[
        OrderController::class,
        'payments'
    ]);

});
    Route::post('/payments/2c2p/callback',[PaymentController::class,'twoC2pCallback']);




