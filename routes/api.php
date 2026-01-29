<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Tenant\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth module (rate limited)
|--------------------------------------------------------------------------
| Public: register-business, login
| Protected: logout, refresh, me
*/
Route::prefix('auth')->group(function () {
    Route::post('register-business', [AuthController::class, 'registerBusiness'])
        ->middleware('throttle:auth-register-business');

    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

/*
|--------------------------------------------------------------------------
| Tenant module (JWT + admin, scoped to current tenant)
|--------------------------------------------------------------------------
| All routes under /tenant/* require auth and are tenant-scoped.
| User management requires admin role.
*/
Route::middleware(['auth:api', 'throttle:api'])->prefix('tenant')->group(function () {
    Route::middleware('admin')->prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('{user}', [UserController::class, 'show']);
        Route::put('{user}', [UserController::class, 'update']);
        Route::patch('{user}', [UserController::class, 'update']);
    });
});
