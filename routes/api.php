<?php

use App\Http\Controllers\Api\ItemApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\SearchSuggestController;
use Illuminate\Support\Facades\Route;

// 公開API（認証不要）
Route::get('/items', [ItemApiController::class, 'index']);
Route::get('/items/{item}', [ItemApiController::class, 'show']);
Route::get('/suggest', [SearchSuggestController::class, 'suggest']);
Route::get('/price-stats', [SearchSuggestController::class, 'priceStats']);

// 認証済みAPI (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [UserApiController::class, 'me']);
    Route::post('/items/{item}/favorites', [ItemApiController::class, 'favorite']);
    Route::delete('/items/{item}/favorites', [ItemApiController::class, 'unfavorite']);
    Route::get('/notifications', [UserApiController::class, 'notifications']);
    Route::patch('/notifications/read-all', [UserApiController::class, 'readAllNotifications']);
    Route::get('/cart', [UserApiController::class, 'cart']);
    Route::post('/auth/token', [UserApiController::class, 'issueToken']);
    Route::delete('/auth/token', [UserApiController::class, 'revokeToken']);
});
