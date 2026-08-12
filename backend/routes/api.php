<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () { // bu grup içindeki tüm route'lara auth:sanctum middleware'ini uygular. ve bu closure içine yazdığın tüm route'lar, bu middleware'i otomatik olarak miras alır.

    Route::get('user', function (Request $request) {
        return $request->user()->load('role', 'department');
    });

    Route::get('/admin/test', function () {
        return response()->json([
            'message' => 'admin alanına erişim başarılı',
        ]);
    })->middleware('role:admin');

    Route::post('/logout', [AuthController::class, 'logout']);
});
