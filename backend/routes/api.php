<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\CrossAnalysisController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WebsiteController;
use App\Http\Controllers\Api\WebsiteScanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post(
        '/register',
        [AuthController::class, 'register']
    );

    Route::post(
        '/login',
        [AuthController::class, 'login']
    );
});

Route::middleware([
    'auth:sanctum',
    'throttle:api',
])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request
            ->user()
            ->load('role', 'department');
    });

    Route::get('/admin/test', function () {
        return response()->json([
            'message' => 'Admin alanına erişim başarılı.',
        ]);
    })->middleware('role:admin');

    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    );

    Route::apiResource(
        'users',
        UserController::class
    );

    Route::middleware('role:admin')->group(function () {
        Route::apiResource(
            'departments',
            DepartmentController::class
        );

        Route::apiResource(
            'roles',
            RoleController::class
        );
    });

    Route::get(
        '/dashboard/summary',
        [DashboardController::class, 'summary']
    );

    Route::get(
        '/documents',
        [DocumentController::class, 'index']
    );

    Route::get(
        '/documents/{document}',
        [DocumentController::class, 'show']
    )->whereNumber('document');

    Route::post(
        '/documents',
        [DocumentController::class, 'store']
    );

    Route::get(
        '/conversations',
        [ConversationController::class, 'index']
    );

    Route::post(
        '/conversations',
        [ConversationController::class, 'store']
    );

    Route::post(
        '/conversations/{conversation}/messages',
        [ConversationController::class, 'storeMessage']
    )->whereNumber('conversation');

    Route::get(
        '/websites',
        [WebsiteController::class, 'index']
    );

    Route::post(
        '/websites',
        [WebsiteController::class, 'store']
    );

    Route::post(
        '/websites/{website}/scan',
        [WebsiteScanController::class, 'store']
    )->whereNumber('website');

    Route::get(
        '/websites/{website}/scans',
        [WebsiteScanController::class, 'index']
    )->whereNumber('website');

    Route::post(
        '/websites/{website}/cross-analysis',
        [CrossAnalysisController::class, 'store']
    )->whereNumber('website');

    Route::get(
        '/scans/{scan}',
        [AuditController::class, 'show']
    )->whereNumber('scan');

    Route::get(
        '/websites/{website}/audit-history',
        [AuditController::class, 'history']
    )->whereNumber('website');
});
